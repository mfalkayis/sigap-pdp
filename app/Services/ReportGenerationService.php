<?php

namespace App\Services;

use App\Contracts\AiServiceInterface;
use App\Enums\HarmCategory;
use App\Enums\IncidentStatus;
use App\Enums\ReportGeneratorType;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\DraftVersion;
use App\Models\Incident;
use App\Models\ReportDraft;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReportGenerationService
{
    public function __construct(
        protected AiServiceInterface $aiService
    ) {}

    /**
     * Generate draf laporan baru atau perbarui draf yang ada (Template deterministik atau Gemini AI dengan fallback).
     */
    public function generate(
        Incident $incident,
        ReportType $type,
        User $user,
        ReportGeneratorType $generatorType = ReportGeneratorType::TEMPLATE
    ): ReportDraft {
        $this->validatePrerequisites($incident, $type);

        $incident->loadMissing(['organization', 'timelineEntries', 'evidences', 'latestAssessment', 'creator']);

        $content = '';
        if ($generatorType === ReportGeneratorType::AI) {
            $content = trim($this->aiService->generateReportNarration($incident, $type));
        }

        if ($content === '') {
            $content = match ($type) {
                ReportType::PDPC => $this->generatePdpcReport($incident),
                ReportType::INDIVIDUAL => $this->generateIndividualNotification($incident),
                ReportType::EXECUTIVE => $this->generateExecutiveSummary($incident),
            };
        }

        return DB::transaction(function () use ($incident, $type, $content, $user, $generatorType) {
            $draft = ReportDraft::where('incident_id', $incident->id)
                ->where('type', $type)
                ->first();

            if (! $draft) {
                $draft = ReportDraft::create([
                    'incident_id' => $incident->id,
                    'type' => $type,
                    'content' => $content,
                    'status' => ReportStatus::DRAFT,
                    'generated_by' => $generatorType,
                    'created_by' => $user->id,
                ]);

                DraftVersion::create([
                    'draft_id' => $draft->id,
                    'version_no' => 1,
                    'content' => $content,
                    'edited_by' => null, // null untuk versi inisial sistem
                    'edited_at' => now(),
                ]);
            } else {
                $nextVersionNo = ($draft->versions()->max('version_no') ?? 0) + 1;

                $draft->update([
                    'content' => $content,
                    'status' => ReportStatus::DRAFT, // Reset ke DRAFT jika sebelumnya FINAL
                    'generated_by' => $generatorType,
                ]);

                DraftVersion::create([
                    'draft_id' => $draft->id,
                    'version_no' => $nextVersionNo,
                    'content' => $content,
                    'edited_by' => $user->id,
                    'edited_at' => now(),
                ]);
            }

            return $draft->fresh(['versions', 'creator', 'finalizer']);
        });
    }

    /**
     * Memperbarui isi konten draf oleh DPO dan mencatat versi revisi baru (UC-10 & UC-12).
     */
    public function updateDraft(ReportDraft $draft, string $newContent, User $user): ReportDraft
    {
        return DB::transaction(function () use ($draft, $newContent, $user) {
            $nextVersionNo = ($draft->versions()->max('version_no') ?? 0) + 1;

            $draft->update([
                'content' => $newContent,
                'status' => ReportStatus::DRAFT, // Bila draf Final diedit, status kembali ke Draft (SRS UC-10)
                'finalized_by' => null,
                'finalized_at' => null,
            ]);

            DraftVersion::create([
                'draft_id' => $draft->id,
                'version_no' => $nextVersionNo,
                'content' => $newContent,
                'edited_by' => $user->id,
                'edited_at' => now(),
            ]);

            return $draft->fresh(['versions', 'creator', 'finalizer']);
        });
    }

    /**
     * Memfinalisasi draf laporan oleh DPO (UC-20).
     */
    public function finalizeDraft(ReportDraft $draft, User $user): ReportDraft
    {
        if (trim($draft->content) === '') {
            throw new InvalidArgumentException('Report content cannot be empty when finalizing.');
        }

        $draft->update([
            'status' => ReportStatus::FINAL,
            'finalized_by' => $user->id,
            'finalized_at' => now(),
        ]);

        return $draft->fresh(['versions', 'creator', 'finalizer']);
    }

    /**
     * Validasi prasyarat bisnis & regulasi sebelum draf dibuat.
     */
    public function validatePrerequisites(Incident $incident, ReportType $type): void
    {
        $assessment = $incident->latestAssessment;

        if ($type === ReportType::PDPC) {
            if ($incident->status !== IncidentStatus::NOTIFIABLE && $incident->status !== IncidentStatus::COMPLETED) {
                throw new InvalidArgumentException('Incident must be assessed as Notifiable before generating the PDPC regulatory report.');
            }
        }

        if ($type === ReportType::INDIVIDUAL) {
            if ($incident->status !== IncidentStatus::NOTIFIABLE && $incident->status !== IncidentStatus::COMPLETED) {
                throw new InvalidArgumentException('Incident must be Notifiable to issue individual affected notifications.');
            }

            $isSignificantHarm = $assessment?->final_significant_harm ?? false;
            $isHighCategory = $assessment?->harm_category === HarmCategory::HIGH;

            if (! $isSignificantHarm && ! $isHighCategory) {
                throw new InvalidArgumentException('Individual notification is only applicable when the incident poses significant harm to data subjects.');
            }
        }

        if ($type === ReportType::EXECUTIVE) {
            if ($incident->status === IncidentStatus::LOGGED_NO_PERSONAL_DATA) {
                throw new InvalidArgumentException('Executive summary cannot be generated for incidents not involving personal data.');
            }

            if ($incident->timelineEntries()->count() === 0) {
                throw new InvalidArgumentException('Executive summary requires at least one chronological timeline entry.');
            }
        }
    }

        /**
     * Generator Template Laporan Regulator Resmi (PDPC / UU PDP No. 27/2022).
     */
    protected function generatePdpcReport(Incident $incident): string
    {
        $assessment = $incident->latestAssessment;
        $dataCategories = $assessment?->data_considered ? implode(', ', $assessment->data_considered) : 'Under Investigation';
        $affectedCount = $incident->confirmed_affected ?? $incident->estimated_affected ?? 'Pending final count';
        $discoveredAtStr = $incident->discovered_at ? $incident->discovered_at->format('Y-m-d H:i T') : 'Unknown';
        $deadlineStr = $incident->deadline_at ? $incident->deadline_at->format('Y-m-d H:i T') : 'Pending DPO Decision';
        $harmScore = $assessment?->harm_score ?? 'Pending';
        $harmCategoryLabel = $assessment?->harm_category?->label() ?? 'Pending Assessment';
        $significantHarmStr = $this->boolToYesNo($assessment?->final_significant_harm);
        $creatorName = $incident->creator?->name ?? 'System';
        $creatorEmail = $incident->creator?->email ?? '-';

        $timelineMarkdown = '';
        foreach ($incident->timelineEntries as $entry) {
            if ($entry->verification_status === \App\Enums\TimelineVerificationStatus::REJECTED) {
                continue;
            }
            $timeStr = $entry->event_time ? $entry->event_time->format('Y-m-d H:i T') : 'Unknown';
            $timelineMarkdown .= "- **[{$timeStr}]**: {$entry->description}\n";
        }
        if (empty($timelineMarkdown)) {
            $timelineMarkdown = "_No timeline records logged yet._\n";
        }

        $evidenceMarkdown = '';
        foreach ($incident->evidences as $evidence) {
            $typeName = $evidence->type ? $evidence->type->value : 'LOG';
            $sizeKb = $evidence->size_bytes ? number_format($evidence->size_bytes / 1024, 2) : '0';
            $evidenceMarkdown .= "- **{$evidence->file_name}** ({$typeName}) - Logged size: {$sizeKb} KB\n";
        }
        if (empty($evidenceMarkdown)) {
            $evidenceMarkdown = "_No technical evidence files attached._\n";
        }

        return <<<MARKDOWN
# DATA BREACH NOTIFICATION REPORT TO REGULATORY AUTHORITY
**Reference:** Personal Data Protection Act (PDPA Section 26D) / Law No. 27 of 2022 on Personal Data Protection  
**Report Reference Code:** {$incident->code}  
**Date of Report:** {$this->formatCurrentDate()}  

---

## 1. INCIDENT OVERVIEW
- **Incident Reference ID:** {$incident->code}
- **Incident Title:** {$incident->title}
- **Date & Time of Discovery:** {$discoveredAtStr}
- **Affected System / Infrastructure:** {$incident->affected_system}
- **Notification Requirement Status:** NOTIFIABLE (Statutory Deadline: {$deadlineStr})

## 2. DESCRIPTION OF THE INCIDENT
{$incident->description}

## 3. ASSESSMENT OF PERSONAL DATA COMPROMISED
- **Total Confirmed Affected Data Subjects:** {$affectedCount} individuals
- **Categories of Personal Data Involved:** {$dataCategories}
- **Assessed Harm Score:** {$harmScore} ({$harmCategoryLabel})
- **Significant Harm Potential:** {$significantHarmStr}
- **Legal Evaluation Rationale:**
{$assessment?->ai_reasoning}

## 4. CHRONOLOGY OF EVENTS (INVESTIGATION TIMELINE)
{$timelineMarkdown}
## 5. TECHNICAL EVIDENCE & FORENSIC ARTIFACTS
{$evidenceMarkdown}
## 6. CONTAINMENT & REMEDIATION MEASURES TAKEN
1. Compromised system assets were isolated from production networking immediately upon discovery.
2. Forensic artifacts and sanitized access logs have been secured for regulatory auditing.
3. Access credentials and affected session tokens have been revoked and cycled.
4. Additional monitoring rules were deployed across affected endpoints.

## 7. DATA PROTECTION OFFICER (DPO) SIGN-OFF
- **Assigned DPO / Reviewer:** {$creatorName} ({$creatorEmail})
- **Status of Report:** PENDING DPO FINAL REVIEW
MARKDOWN;
    }

    /**
     * Generator Draf Surat Pemberitahuan kepada Individu Korban Terdampak (UC-08).
     */
    protected function generateIndividualNotification(Incident $incident): string
    {
        $assessment = $incident->latestAssessment;
        $incident->loadMissing(['organization', 'creator']);
        $dataCategories = $assessment?->data_considered ? implode(', ', $assessment->data_considered) : 'General identification details';
        $discoveredDateStr = $incident->discovered_at ? $incident->discovered_at->format('F d, Y') : 'recently';
        $orgName = $incident->organization?->name ?? 'Data Protection Office';
        $contactEmail = $incident->creator?->email ?? 'privacy@organization.com';
        $contactWebsite = $incident->organization?->website ?: 'Available upon request';

        return <<<MARKDOWN
# NOTICE OF DATA BREACH INCIDENT
**Date:** {$this->formatCurrentDate()}  
**Incident Reference:** {$incident->code}  

Dear Valued User / Customer,

We are writing to inform you of a recent security incident involving your personal data that was processed on our system ({$incident->affected_system}). We take the privacy and security of your personal data with utmost seriousness and want to provide transparent information on what occurred and how you can protect yourself.

---

### What Happened?
On {$discoveredDateStr}, our security team detected unauthorized access affecting {$incident->affected_system}. We initiated immediate incident response and containment procedures to prevent further unauthorized access.

### What Information Was Involved?
Based on our forensic analysis to date, the personal data elements potentially affected include:
- **{$dataCategories}**

### What We Are Doing
- We have isolated and secured the vulnerable endpoints.
- We have notified the competent Data Protection Regulatory Authority in accordance with legal obligations.
- Enhanced multi-factor security controls and monitoring safeguards have been implemented.

### Recommended Steps You Can Take to Protect Yourself
1. **Change Passwords**: Immediately update passwords on any accounts where you may have used similar credentials.
2. **Be Vigilant for Phishing**: Watch out for suspicious emails, SMS, or calls claiming to be from official services asking for passwords or financial codes.
3. **Monitor Account Activity**: Review your transaction statements and login activities regularly.

### Contact Information
If you have questions or require further assistance regarding this incident, please contact our Data Protection Office:
- **Email:** {$contactEmail}
- **Website / Support:** {$contactWebsite}

Sincerely,  
**Data Protection Office — {$orgName}**
MARKDOWN;
    }

    /**
     * Generator Ringkasan Eksekutif untuk Manajemen (UC-09 & UC-14).
     */
    protected function generateExecutiveSummary(Incident $incident): string
    {
        $assessment = $incident->latestAssessment;
        $affectedCount = $incident->confirmed_affected ?? $incident->estimated_affected ?? 'Under Assessment';
        $discoveredDateStr = $incident->discovered_at ? $incident->discovered_at->format('F d, Y') : 'recently';
        $statusLabel = $incident->status->label();
        $harmCategoryLabel = $assessment?->harm_category?->label() ?? 'Pending';
        $harmScore = $assessment?->harm_score ?? 'Pending';
        $notifiableStr = $this->boolToYesNo($incident->status === IncidentStatus::NOTIFIABLE);
        $deadlineStr = $incident->deadline_at ? $incident->deadline_at->format('Y-m-d H:i T') : 'Not applicable';

        return <<<MARKDOWN
# EXECUTIVE SUMMARY: SECURITY & DATA PRIVACY INCIDENT
**Strictly Confidential - For Executive Management Only**  
**Incident Code:** {$incident->code} | **Date:** {$this->formatCurrentDate()}  

---

### 1. Executive Summary
A cybersecurity and personal data breach incident was detected on **{$discoveredDateStr}** affecting the **{$incident->affected_system}** environment. Initial containment has been executed, and impact assessments have been conducted pursuant to Personal Data Protection Act compliance requirements.

### 2. Business & Legal Impact Overview
- **Regulatory Status:** {$statusLabel}
- **Confirmed Affected Individuals:** {$affectedCount}
- **Assessed Harm Level:** {$harmCategoryLabel} (Score: {$harmScore})
- **Regulatory Notification Requirement:** {$notifiableStr}
- **72-Hour Statutory Deadline:** {$deadlineStr}

### 3. Key Risks to the Organization
1. **Regulatory Sanction Exposure**: Failure to report within statutory limits may incur regulatory scrutiny or administrative penalties.
2. **Reputational Impact**: Notification to data subjects requires prompt, empathetic, and coordinated public communications.
3. **Operational Disruption**: Containment protocols may require temporary performance degradation on {$incident->affected_system}.

### 4. Next Steps & Recommended Action Plan
- Finalize and submit formal regulatory report before statutory deadline.
- Authorize direct notification to affected individuals as required.
- Conduct comprehensive post-incident infrastructure hardening.
MARKDOWN;
    }

    protected function formatCurrentDate(): string
    {
        return now()->format('F d, Y');
    }

    protected function boolToYesNo(?bool $value): string
    {
        return $value ? 'YES' : 'NO';
    }
}