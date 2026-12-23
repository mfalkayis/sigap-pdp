# SiGAP-PDP — Personal Data Breach Notification & Compliance Platform

Platform SaaS berbasis web untuk mengelola insiden kebocoran data pribadi dari deteksi awal, investigasi forensik berbantuan AI, asesmen kewajiban pelaporan 72 jam (*notifiability*), hingga penyusunan dokumen kepatuhan resmi sesuai **PDPA Section 26D (Singapura)** dan **UU No. 27 Tahun 2022 (UU PDP Indonesia)**.

---

## Fitur Utama

- **Multi-Tenant Organization Isolation**: Setiap organisasi memiliki ruang kerja (`organizations`) yang terisolasi penuh untuk data insiden, pengguna, langganan, notifikasi, dan jejak audit.
- **Autentikasi, RBAC & Keamanan**:
  - 3 peran utama: **Data Protection Officer (DPO)**, **IT Staff** (berbasis penugasan per insiden), dan **Management** (tampilan *read-only Executive Summary*).
  - Registrasi DPO mandiri dengan **verifikasi email (kode 6 digit + signed link)** dan **Strict Google OAuth 2.0** (`Sign in with Google` vs `Sign up with Google`).
  - Rate limiting, account lockout (5x gagal login / 15 menit), PHP2Shell runtime hardening (`docker/php/security.ini`), dan OWASP HTTP security headers.
- **Investigasi Forensik & Ekstraksi Linimasa AI**:
  - Unggah bukti log server (`.log`, `.txt`, `.csv`, `.json`, `.pdf` hingga 10 MB) atau catatan narasi investigator.
  - **PII Masking otomatis** (`DataMaskingService`) sebelum konten dikirim ke layanan AI eksternal (Gemini).
  - Ekstraksi linimasa kronologis berbantuan AI + tambah/edit/verifikasi manual (*human-in-the-loop*).
- **Asesmen Dampak & Tenggat 72 Jam**:
  - Konfirmasi jumlah individu terdampak, perhitungan skor *Significant Harm*, persetujuan atau *override* DPO dengan justifikasi tertulis, serta aktivasi hitung mundur tenggat 72 jam.
  - Pengingat otomatis (48 jam, 24 jam, 6 jam, *overdue*) melalui notifikasi in-app dan HTML email SMTP via `sigap_scheduler`.
- **Pelaporan Regulasi & Jejak Audit**:
  - Pembuatan draf **Regulator Report (PDPC)**, **Individual Notice**, dan **Executive Summary** (Template & AI), riwayat revisi versi, penguncian (*Finalize*), ekspor Markdown, tampilan **Cetak / PDF A4 resmi**, serta pencatatan bukti pelaporan eksternal.
  - **Immutable Audit Log** (*append-only*) untuk seluruh keputusan kepatuhan dan aktivitas akun.
- **Langganan & Pembayaran Midtrans**:
  - Paket **Free** (maks. 3 insiden aktif & 3 akun aktif) dan **Premium 30-Day Pass** (**Unlimited** insiden & akun aktif + AI drafting lanjutan).
  - Integrasi **Midtrans Snap** (mode Sandbox asli & Local Simulator) dengan verifikasi webhook SHA-512 idempoten, sinkronisasi status otomatis, pembatalan order Pending, dan pengiriman email invoice (`PaymentReceiptMail`).

---

## Tech Stack

| Layer | Teknologi |
| :--- | :--- |
| **Backend** | Laravel 13 (PHP 8.4-FPM + OPcache) |
| **Frontend** | Vue.js 3 + Inertia.js v3 + Vite 8 |
| **Styling** | Tailwind CSS v4 + Custom Design Tokens |
| **Database** | MySQL 8.0 |
| **AI Engine** | Google Gemini API (dengan PII masking & fallback) |
| **Payment Gateway** | Midtrans Snap API (Sandbox / Production / Simulator) |
| **Infrastructure** | Docker, Docker Compose, Nginx, Caddy 2 (Auto-HTTPS) |

---

## Menjalankan di Lingkungan Lokal (Development)

### Prasyarat
- Docker Desktop (running)
- Git

### Setup Awal

```bash
# 1. Clone repository
git clone https://github.com/mfalkayis/sigap-pdp.git
cd sigap-pdp

# 2. Salin konfigurasi environment & lengkapi kredensial (SMTP, Google OAuth, Midtrans, Gemini)
cp .env.example .env

# 3. Build dan jalankan seluruh container (app, nginx, mysql, queue, scheduler)
docker compose up -d --build

# 4. Install dependensi PHP & generate APP_KEY
docker compose exec app composer install
docker compose exec app php artisan key:generate

# 5. Jalankan migrasi & seeder akun demo
docker compose exec app php artisan migrate --seed

# 6. Build aset frontend Vite
docker compose run --rm node npm ci
docker compose run --rm node node ./node_modules/vite/bin/vite.js build
```

### Akses Lokal & Akun Demo

- **Web App**: `http://localhost:8000`
- **Akun Demo Seeder** *(password: `password123`)*:
  - DPO: `dpo@sigap.test`
  - IT Staff: `itstaff@sigap.test`
  - Management: `management@sigap.test`

### Pengujian Otomatis (PHPUnit)

```bash
docker compose exec -T app php artisan test
```

Seluruh **82 pengujian otomatis** mencakup autentikasi & RBAC, honeypot registrasi, reset kata sandi mandiri, isolasi multi-tenant, Google OAuth, verifikasi email, masking PII & ekstraksi AI, asesmen 72 jam, pelaporan PDF (sanitasi XSS), audit log, dan integrasi Midtrans.

---

## Deploy Produksi (VPS + Docker Compose + Auto-HTTPS)

Repositori ini dilengkapi konfigurasi produksi siap pakai (`Dockerfile`, `docker-compose.prod.yml`, `docker/production/`, `deploy/deploy.sh`, dan `deploy/backup-db.sh`).

Lihat panduan lengkap langkah demi langkah di [deploy/VPS_DEPLOYMENT_GUIDE.md](deploy/VPS_DEPLOYMENT_GUIDE.md).

---

## GitFlow & Semantic Versioning

Proyek ini menerapkan **GitFlow** ketat dan **Semantic Versioning 2.0.0** (`vMAJOR.MINOR.PATCH`):

```text
main         ← Release-only (ditandai Annotated Git Tag, mis. v1.0.0, v1.0.1)
develop      ← Cabang integrasi harian
feature/*    ← Fitur baru (dari develop)
fix/*        ← Perbaikan bug / security patch (dari develop)
chore/*      ← Konfigurasi, tooling, deployment (dari develop)
release/*    ← Persiapan rilis versi baru (CHANGELOG & version bump)
```

Riwayat rilis lengkap tercatat pada [CHANGELOG.md](CHANGELOG.md).

---

## Author

**Muhammad Farel Alkayis** (NIM: 11241053) — Implementasi Proses Perangkat Lunak (IPPL)
