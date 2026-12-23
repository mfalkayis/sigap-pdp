# Changelog

All notable changes to **SiGAP-PDP** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.2.3] - 2026-12-23

### Added
- **Self-Service Password Reset (`/forgot-password` & `/reset-password/{token}`)**: Added `ForgotPassword.vue`, `ResetPassword.vue`, rate-limited reset link/update endpoints (`throttle:5,1`), lockout clearing, and audit logging.
- **Anti-Bot Registration Honeypot**: Added hidden `website` honeypot validation (`nullable|max:0`) on `AuthController::register()` and `Register.vue` alongside existing rate limiting.

### Security
- **Extended PII Masking (`DataMaskingService`)**: Added masking patterns for Singapore NRIC/FIN (`S*****67A`), hyphen/space-formatted credit cards, and international/local phone numbers (`+62`).
- **Strict Markdown-to-HTML Sanitization on Print/PDF**: Configured `Str::markdown()` in `ReportController::printView()` with `html_input => 'strip'` and `allow_unsafe_links => false` to prevent XSS.

---

## [1.2.2] - 2026-12-17

### Fixed
- Translated remaining Indonesian enum `label()` strings (`ReportType`, `ReportStatus`, `ReportGeneratorType`, `AiFeature`, `AiRequestStatus`) to 100% English so flash notifications and report labels are completely consistent.

---

## [1.2.1] - 2026-12-13

### Performance
- **Asynchronous AI Evidence Analysis (`AnalyzeEvidenceTimelineJob`)**: Offloaded Gemini AI timeline extraction from the synchronous upload HTTP request and `DB::transaction` into a background Laravel Queue Job, reducing evidence upload response time from ~5s to < 0.5s.
- **Smart Skip for Captionless Images**: Skipped unnecessary Gemini API calls when uploading image/screenshot evidence without an investigator caption (`ai_status = SKIPPED`).

### Added
- Added `ai_status` tracking column (`PENDING`, `COMPLETED`, `SKIPPED`, `FAILED`) on `evidences`, live `Analyzing...` status indicators in the Evidence and Timeline panels, and automatic silent partial reload on the Incident Detail view until background extraction completes.

---

## [1.2.0] - 2026-12-13

### Added
- **Real Gemini AI Report Drafting**: Wired `GeminiAiService::generateReportNarration()` for PDPC, Individual Notice, and Executive Summary reports using PII-sanitized incident records, token/latency logging in `ai_request_logs`, and automatic template fallback.
- **PDF, DOCX & Screenshot Evidence Ingestion**: Added selectable-text PDF extraction (`smalot/pdfparser`), native PHP `.docx` paragraph extraction, and Screenshot/Image uploads with PII-masked investigator captions and organization-scoped secure image preview (`/incidents/{id}/evidence/{evidenceId}/preview`).
- **Customizable Organization Letterhead & Formal Corporate PDF**: Added organization branding fields (`logo_path`, `address`, `phone`, `website`, `dpo_title`), `POST /organization/letterhead` endpoint, live **Customize Letterhead** modal, and **A4 / US Letter / F4** paper size selector on the redesigned 100% English corporate Print/PDF report.
- **Custom Confirmation Modals (`ConfirmModal.vue`)**: Replaced 100% of native browser `confirm()` dialogs across Evidence, Reports, Staff Assignment, Users, and Billing.

### Changed
- Disabled the duplicate Inertia loading spinner (`showSpinner: false`), keeping only the single horizontal progress bar.
- Standardized remaining UI and report strings to 100% English.

### Performance
- Added 30-second shared-prop caching for workspace subscription usage and user notifications in `HandleInertiaRequests`.
- Enabled Inertia v3 hover `prefetch` on primary navigation links, production OPcache zero-stat (`opcache.validate_timestamps=0`), and Nginx Gzip compression.

---

## [1.1.0] - 2026-12-05

### Added
- Minimalist Geometric Shield & Data Pulse vector brand logo (`BrandLogo.vue`) installed across Navbar, Landing Page, Login, Register, Verify Email, and browser favicon (`public/favicon.svg`).

### Changed
- Removed Quick Demo Login buttons and prefilled demo credentials from the Sign In page (`/login`) for production readiness.
- Replaced notification bell emoji in the navbar with a minimalist monochrome SVG icon and removed raw checkmarks/emojis from global flash banners and the A4 PDF print view.

---

## [1.0.2] - 2026-12-05

### Documentation
- Updated `README.md` with complete feature summary, Laravel 13 / PHP 8.4 / Vue 3 / Tailwind CSS v4 tech stack, local Docker & PHPUnit setup (74 automated tests), VPS production deployment guide reference, and GitFlow / Semantic Versioning workflow.

---

## [1.0.1] - 2026-12-05

### Changed
- Cleaned repository tracking via `.gitignore`: untracked internal AI instruction notes (`AGENT.md`, `AGENTS.md`, `CLAUDE.md`, `documentation.md`) and compiled Vite build artifacts (`/public/build/`).

### Security
- Added `.gitignore` safeguards for environment variants (`.env.*` excluding `.env.example`), database backups (`/backups/`, `*.sql`, `*.sql.gz`), and locally uploaded incident evidences (`/storage/app/private/evidences/`).

---

## [1.0.0] - 2026-12-05

First stable production-ready release implementing all 27 SRS Use Cases, 15 SDD core tables, multi-tenant organization isolation, Google OAuth 2.0, email verification, real Midtrans Sandbox integration, and VPS Docker Compose deployment.

### Added
- **Multi-Tenant Organization Isolation**: Dedicated `organizations` workspace scoping across `users`, `incidents`, `subscriptions`, `audit_logs`, and reminder commands.
- **Authentication & Verification**:
  - RBAC roles (`DPO`, `IT_STAFF`, `MANAGEMENT`), IP + account lockout (5 failed attempts / 15-minute cooldown).
  - DPO self-registration (`/register`) with optional organization name, 6-digit email verification code + signed verification link (`VerifyEmailCodeMail`).
  - Strict Google OAuth 2.0 (`Sign in with Google` vs `Sign up with Google`) with `prompt=select_account` and CSRF `state` protection.
- **Breach Incident Management & Forensics**:
  - Incident intake, inline editing, IT Staff assignment & immediate revocation, and Management read-only Executive Summary view.
  - Evidence upload (`.log`, `.txt`, `.csv`, `.json`, `.pdf` up to 10MB + investigator notes), automated PII masking (`DataMaskingService`), AI chronological timeline extraction (Gemini), manual timeline CRUD + DPO verification, and evidence deletion.
- **Compliance Assessment & Statutory Reporting**:
  - Confirmed affected count lock, automated Significant Harm scoring, DPO Approve / Override decision with justification, and 72-hour statutory deadline activation.
  - Regulator Report (PDPC), Individual Notice, and Executive Summary generation (Template & AI), revision history, finalization lock, Markdown export, A4 Print/PDF view, and external submission closure.
- **Audit Trail & Automated Reminders**:
  - Append-only immutable `audit_logs` with human-readable action labels and filtering.
  - In-app + HTML SMTP email reminders (`DeadlineReminderMail`, `SubscriptionReminderMail`) driven by `sigap_scheduler` (`schedule:work`).
- **SaaS Landing Page, FAQ & Billing (Midtrans)**:
  - Public SaaS landing page (`/`), interactive compliance FAQ (`/faq`), Free (3/3) vs Premium (Unlimited) quota enforcement.
  - Midtrans Snap Sandbox & Local Simulator integration with SHA-512 idempotent webhook, automatic post-Snap status sync, pending order reuse, cancel API, and HTML `PaymentReceiptMail` invoices.
- **Production Deployment Infrastructure**:
  - Multi-stage production `Dockerfile`, `docker-compose.prod.yml` (Caddy Auto-HTTPS, Nginx, PHP 8.4-FPM, isolated MySQL 8, Queue, Scheduler), `deploy/deploy.sh`, `deploy/backup-db.sh`, and `deploy/VPS_DEPLOYMENT_GUIDE.md`.

### Security
- PHP2Shell runtime hardening (`docker/php/security.ini`), Nginx `client_max_body_size 12M`, OWASP HTTP security headers, and `trustProxies` for HTTPS reverse proxies.
- Google OAuth `email_verified` enforcement, Pre-Account Takeover password invalidation, non-auto-login email verification links, and `POST /register` rate limiting (`throttle:5,1`).
