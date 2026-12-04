<?php

namespace App\Models;

use App\Enums\IncidentStatus;
use App\Enums\PersonalDataInvolvement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'code',
        'title',
        'discovered_at',
        'affected_system',
        'description',
        'involves_personal_data',
        'estimated_affected',
        'confirmed_affected',
        'confirmed_by',
        'confirmed_at',
        'status',
        'deadline_at',
        'completed_at',
        'created_by',
        'archived_at',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'discovered_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'involves_personal_data' => PersonalDataInvolvement::class,
            'status' => IncidentStatus::class,
            'estimated_affected' => 'integer',
            'confirmed_affected' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Incident $incident) {
            if ($incident->organization_id === null && $incident->created_by) {
                $incident->organization_id = User::where('id', $incident->created_by)->value('organization_id');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Relasi ke pembuat insiden (User).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke DPO yang mengonfirmasi data terdampak (User).
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Relasi ke seluruh berkas/narasi bukti (Evidence).
     */
    public function evidences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Evidence::class)->orderBy('uploaded_at', 'desc');
    }

    /**
     * Relasi ke linimasa kronologi kejadian (TimelineEntry).
     */
    public function timelineEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TimelineEntry::class)->orderBy('event_time', 'asc');
    }

    /**
     * Relasi ke seluruh riwayat assessment kepatuhan (Assessment).
     */
    public function assessments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Assessment::class)->orderBy('created_at', 'desc');
    }

    /**
     * Relasi ke assessment kepatuhan terbaru.
     */
    public function latestAssessment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Assessment::class)->latestOfMany();
    }

        /**
     * Relasi ke seluruh draf laporan insiden (ReportDraft).
     */
    public function reportDrafts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReportDraft::class)->orderBy('created_at', 'desc');
    }

    /**
     * Relasi ke draf laporan regulator (UU PDP).
     */
    public function pdpcReportDraft(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ReportDraft::class)->where('type', \App\Enums\ReportType::PDPC);
    }

    /**
     * Relasi ke catatan penyerahan laporan resmi ke regulator (ReportSubmission).
     */
    public function reportSubmissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReportSubmission::class)->orderBy('submitted_at', 'desc');
    }


    /**
     * Otomatis menghasilkan kode insiden berikutnya (contoh: INC-2026-001).
     */
    public static function generateNextCode(): string
    {
        $year = date('Y');
        $prefix = "INC-{$year}-";

        $lastIncident = self::where('code', 'like', "{$prefix}%")
            ->orderBy('code', 'desc')
            ->first();

        if (! $lastIncident) {
            return "{$prefix}001";
        }

        $lastNumber = (int) substr($lastIncident->code, strlen($prefix));
        $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);

        return "{$prefix}{$nextNumber}";
    }

    /**
     * Menghitung sisa jam menuju tenggat notifikasi (deadline_at).
     */
    public function remainingHours(): ?int
    {
        if (! $this->deadline_at) {
            return null;
        }

        return (int) now()->diffInHours($this->deadline_at, false);
    }

    /**
     * Apakah tenggat waktu sudah kadaluarsa?
     */
    public function isDeadlineOverdue(): bool
    {
        return $this->deadline_at && $this->deadline_at->isPast();
    }

    /**
     * Apakah tenggat waktu mendekati batas kritis (< 24 jam tersisa)?
     */
    public function isDeadlineApproaching(): bool
    {
        if (! $this->deadline_at || $this->isDeadlineOverdue()) {
            return false;
        }

        return $this->deadline_at->diffInHours(now()) <= 24;
    }

    /**
     * Relasi ke jejak audit log pemanggilan AI (AiRequestLog).
     */
    public function aiRequestLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AiRequestLog::class)->orderBy('occurred_at', 'desc');
    }

    /**
     * Relasi ke seluruh riwayat penugasan IT Staff (IncidentAssignment - UC-16).
     */
    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IncidentAssignment::class)->orderBy('assigned_at', 'desc');
    }

    /**
     * Relasi khusus penugasan IT Staff yang masih aktif (belum di-revoke).
     */
    public function activeAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(IncidentAssignment::class)->whereNull('revoked_at');
    }

    /**
     * Memeriksa apakah pengguna berhak mengakses insiden ini (UC-16 RBAC & Assignment Rule).
     */
    public function isAccessibleBy(User $user): bool
    {
        if ($this->organization_id !== null && $user->organization_id !== null && $this->organization_id !== $user->organization_id) {
            return false;
        }

        if ($user->isDpo() || $user->isManagement()) {
            return true;
        }

        // Untuk IT Staff: jika pernah ada record di incident_assignments, harus yang masih aktif (revoked_at === null)
        $hasAnyAssignmentRecord = $this->assignments()->where('user_id', $user->id)->exists();
        if ($hasAnyAssignmentRecord) {
            return $this->activeAssignments()->where('user_id', $user->id)->exists();
        }

        // Fallback bagi IT Staff pelapor awal insiden yang belum memiliki entri assignment eksplisit
        return $this->created_by === $user->id;
    }
}
