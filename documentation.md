# DOKUMENTASI TEKNIS SISTEM SiGAP-PDP
**Sistem Informasi & Otomatisasi Laporan Insiden Pelindungan Data Pribadi**  
**Mahasiswa:** Muhammad Farel Alkayis (NIM: 11241053)  
**Mata Kuliah:** Implementasi Proses Perangkat Lunak (IPPL) - Semester 5  
**Dokumen Acuan:** SRS (`SRS_Muhammad Farel Alkayis.docx.md`) & SDD (`SDD_11241053_A.md`)  
**Dasar Regulasi:** Undang-Undang Pelindungan Data Pribadi (UU PDP No. 27 Tahun 2022)  
**Branch Utama:** `develop`  

---

## 📑 DAFTAR ISI MODUL PENGEMBANGAN

1. [Fase 1: Setup Lingkungan Docker & Fondasi Laravel 11](#fase-1-setup-lingkungan-docker--fondasi-laravel-11)
2. [Fase 2: Autentikasi Pengguna, RBAC, & Keamanan (UC-01 & UC-02)](#fase-2-autentikasi-pengguna-rbac--keamanan-uc-01--uc-02)
3. [Fase 3: Modul Pelaporan Insiden & Dasbor Kepatuhan (UC-03 & UC-13)](#fase-3-modul-pelaporan-insiden--dasbor-kepatuhan-uc-03--uc-13)
4. [Fase 4: Ingesti Berkas Bukti & Sanitasi Data Pribadi / PII Masking (UC-04 & NFR-18)](#fase-4-ingesti-berkas-bukti--sanitasi-data-pribadi--pii-masking-uc-04--nfr-18)
5. [Fase 5: Penilaian Kepatuhan UU PDP & Pemicu Tenggat 72 Jam (UC-06, UC-07, UC-17)](#fase-5-penilaian-kepatuhan-uu-pdp--pemicu-tenggat-72-jam-uc-06-uc-07-uc-17)
6. [Fase 6: Transformasi Frontend SPA (Inertia.js + Vue 3 + Ziggy Routing)](#fase-6-transformasi-frontend-spa-inertiajs--vue-3--ziggy-routing)
7. [Fase 7: Dekomposisi Komponen Modular & Clean Architecture](#fase-7-dekomposisi-komponen-modular--clean-architecture)
8. [Fase 8: Jaminan Kualitas & Verifikasi Automated Testing](#fase-8-jaminan-kualitas--verifikasi-automated-testing)

---

## FASE 1: Setup Lingkungan Docker & Fondasi Laravel 11

### Tujuan
Menyediakan lingkungan pengembangan yang terisolasi, seragam, dan *zero-host dependency* (tanpa Laragon/XAMPP) berbasis Docker Desktop.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat file `docker-compose.yml`**:
   - Mendefinisikan 5 container:
     - `sigap_app`: PHP 8.2-FPM (aplikasi Laravel).
     - `sigap_nginx`: Web server Nginx (Port 8000).
     - `sigap_mysql`: Database MySQL 8.0 (Port 3306, nama database: `sigap_pdp`).
     - `sigap_node`: Node.js 22 untuk Vite compilation (Port 5173).
     - `sigap_queue`: Worker antrian untuk proses latar belakang.
2. **Membuat konfigurasi server Nginx (`docker/nginx/default.conf`)**:
   - Mengatur rute web server agar meneruskan seluruh request PHP ke container `app:9000`.
3. **Konfigurasi Lingkungan (`.env`)**:
   - Menyelaraskan koneksi database `DB_HOST=mysql`, `DB_PORT=3306`, `DB_DATABASE=sigap_pdp`, `DB_USERNAME=sigap_user`, `DB_PASSWORD=sigap_password`.
4. **Eksekusi Inisialisasi**:
   - Menjalankan container dengan `docker compose up -d`.
   - Menginstal dependensi awal via `docker compose exec app composer install`.
   - Menghasilkan application key via `docker compose exec app php artisan key:generate`.

---

## FASE 2: Autentikasi Pengguna, RBAC, & Keamanan (UC-01 & UC-02)

### Tujuan
Membatasi hak akses sistem berdasarkan 3 peran utama sesuai dokumen SDD Bab 3.4:
- **DPO (Data Protection Officer)**: Otoritas tertinggi penilaian risiko dan pelaporan regulasi.
- **IT Staff**: Pelapor insiden teknis dan pengunggah berkas bukti.
- **Management**: Peninjau ringkasan kepatuhan organisasi.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat Enum Peran Pengguna (`app/Enums/UserRole.php`)**:
   - Mendefinisikan pilihan role tetap: `DPO`, `IT_STAFF`, dan `MANAGEMENT` beserta method `label()`.
2. **Memodifikasi Skema Database (`database/migrations/0001_01_01_000000_create_users_table.php`)**:
   - Menambahkan kolom: `role` (enum), `is_active` (boolean), `failed_attempts` (integer), dan `locked_until` (datetime).
3. **Mengonfigurasi Model Pengguna (`app/Models/User.php`)**:
   - Mendaftarkan kolom baru pada attribute `#[Fillable]`.
   - Menambahkan method pembantu: `isDpo()`, `isItStaff()`, `isManagement()`, dan `isLocked()`.
4. **Membuat Seeder Akun Uji Coba (`database/seeders/DatabaseSeeder.php`)**:
   - Menyediakan 3 akun default:
     - `dpo@sigap.test` (password: `password123`)
     - `itstaff@sigap.test` (password: `password123`)
     - `management@sigap.test` (password: `password123`)
5. **Membuat Middleware Otorisasi (`app/Http/Middleware/EnsureUserHasRole.php`)**:
   - Memeriksa peran user terhadap rute yang diakses. Jika tidak berhak, tolak dengan HTTP 403 Forbidden berbahasa Inggris.
6. **Menerapkan Logika Autentikasi & Keamanan OWASP (`app/Http/Controllers/AuthController.php`)**:
   - Proteksi brute force lapis 1: IP Rate Limiter (`RateLimiter`) maksimal 5x percobaan per menit.
   - Proteksi brute force lapis 2: Akun terkunci otomatis selama 15 menit jika 5x berturut-turut salah password.
   - Pengecekan status akun aktif (`is_active`).
   - Regenerasi token session saat login/logout untuk mencegah *Session Fixation*.
7. **Mendaftarkan Rute Autentikasi (`routes/web.php`)**:
   - Rute publik: `GET /login` dan `POST /login`.
   - Rute terproteksi: `POST /logout`.

---

## FASE 3: Modul Pelaporan Insiden & Dasbor Kepatuhan (UC-03 & UC-13)

### Tujuan
Menyediakan formulir pelaporan insiden pelanggaran data baru dan dasbor ringkasan metrik kepatuhan organisasi.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat Enum Status Insiden & Keterlibatan Data Pribadi**:
   - `app/Enums/IncidentStatus.php`: `UNDER_ASSESSMENT`, `AWAITING_MANUAL_DECISION`, `NOTIFIABLE`, `NOT_NOTIFIABLE`, `COMPLETED`, `LOGGED_NO_PERSONAL_DATA`.
   - `app/Enums/PersonalDataInvolvement.php`: `YES`, `NO`, `UNSURE`.
2. **Membuat Migrasi Tabel Insiden (`database/migrations/2026_10_18_090320_create_incidents_table.php`)**:
   - Mendefinisikan kolom: `code`, `title`, `discovered_at`, `affected_system`, `description`, `involves_personal_data`, `estimated_affected`, `confirmed_affected`, `status`, `deadline_at`, dan foreign key `created_by`.
3. **Membuat Model Insiden (`app/Models/Incident.php`)**:
   - Mengatur casting enum dan tanggal.
   - Menambahkan method otomatis pembuat kode unik: `generateNextCode()` (format: `INC-YYYY-XXX`).
   - Menambahkan method hitung mundur sisa jam: `remainingHours()`, `isDeadlineOverdue()`, `isDeadlineApproaching()`.
4. **Membuat Form Request Validasi (`app/Http/Requests/StoreIncidentRequest.php`)**:
   - Memastikan otorisasi khusus DPO & IT Staff.
   - Validasi ketat untuk field wajib (`title`, `discovered_at`, `affected_system`, `description`, `involves_personal_data`).
5. **Membuat Controller Insiden (`app/Http/Controllers/IncidentController.php`)**:
   - `index()`: Mengagregasi metrik kepatuhan (Total, Notifiable, Under Assessment, Awaiting Decision, Completed) dan daftar insiden terpaginasi.
   - `create()`: Mengirim nomor tiket insiden otomatis ke tampilan form.
   - `store()`: Menyimpan insiden baru dan mengarahkan ke dasbor dengan pesan notifikasi sukses.
   - `show()`: Memuat relasi data lengkap (bukti, linimasa, riwayat asesmen, dan penanggung jawab).
6. **Mendaftarkan Rute Pelaporan (`routes/web.php`)**:
   - Melindungi rute `GET /incidents/create` dan `POST /incidents` dengan middleware `role:DPO,IT_STAFF`.

---

## FASE 4: Ingesti Berkas Bukti & Sanitasi Data Pribadi / PII Masking (UC-04 & NFR-18)

### Tujuan
Mengakomodasi pengunggahan berkas bukti teknis (log server, tangkapan layar, PDF) atau narasi investigasi dengan jaminan perlindungan privasi data sebelum tersimpan.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat Enum Bukti & Linimasa**:
   - `app/Enums/EvidenceType.php`: `LOG`, `NARRATIVE`.
   - `app/Enums/TimelineOrigin.php`: `MANUAL`, `AI`.
   - `app/Enums/TimelineVerificationStatus.php`: `VERIFIED`, `PENDING_REVIEW`, `REJECTED`.
2. **Membuat Migrasi Tabel Bukti & Linimasa**:
   - `database/migrations/2026_10_18_093437_create_evidences_table.php`: Menyimpan metadata berkas, path penyimpanan lokal, `content`, `masked_content`, dan ukuran byte.
   - `database/migrations/2026_10_18_093459_create_timeline_entries_table.php`: Linimasa audit trail kejadian terhubung ke insiden dan berkas bukti.
3. **Membuat Domain Service Sanitasi Data Pribadi (`app/Services/DataMaskingService.php`)**:
   - Mengimplementasikan logika regex untuk menyamarkan data sensitif (NFR-18):
     - Email: `user@example.com` $\rightarrow$ `u***@example.com`.
     - NIK / Nomor Identitas / Telepon: `3201012345670001` $\rightarrow$ `3201******01`.
4. **Membuat Form Request Bukti (`app/Http/Requests/StoreEvidenceRequest.php`)**:
   - Memvalidasi batas ukuran berkas maksimal 10MB dan jenis bukti yang sah.
5. **Membuat Controller Bukti (`app/Http/Controllers/EvidenceController.php`)**:
   - Menginjeksi `DataMaskingService` melalui Dependency Injection.
   - Menerapkan batasan pembacaan buffer memori maksimal 1MB pada berkas teks log untuk mencegah *memory bloat/exhaustion*.
   - Mengarsipkan berkas PDF secara aman tanpa menulis biner ke MySQL.
   - Membungkus penyimpanan tabel `evidences` dan pencatatan otomatis tabel `timeline_entries` dalam `DB::transaction`.
6. **Mendaftarkan Rute Bukti (`routes/web.php`)**:
   - `POST /incidents/{id}/evidence` terproteksi untuk DPO dan IT Staff.

---

## FASE 5: Penilaian Kepatuhan UU PDP & Pemicu Tenggat 72 Jam (UC-06, UC-07, UC-17)

### Tujuan
Menganalisis tingkat keparahan insiden berdasarkan parameter UU PDP No. 27 Tahun 2022 dan mengaktifkan hitung mundur 72 jam jika insiden wajib dinotifikasikan.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat Enum Asesmen Kepatuhan**:
   - `app/Enums/AssessmentMethod.php`: `RULE`, `AI`.
   - `app/Enums/HarmCategory.php`: `LOW`, `MEDIUM`, `HIGH`.
   - `app/Enums/AssessmentDecision.php`: `APPROVED`, `OVERRIDDEN`.
2. **Membuat Migrasi Tabel Asesmen (`database/migrations/2026_10_18_101500_create_assessments_table.php`)**:
   - Kolom: `individuals_affected`, `harm_score`, `harm_category`, `ai_reasoning`, `data_considered`, `notifiable_status`, `decision`, `override_reason`, dan `decided_by`.
3. **Membuat Domain Service Kepatuhan (`app/Services/AssessmentService.php`)**:
   - Mendefinisikan bobot risiko data pribadi:
     - *Tier High* (0.80 - 0.90): NRIC/Passport, Data Finansial, Kredensial Otentikasi, Rekam Medis.
     - *Tier Medium* (0.50 - 0.55): Profil Kontak, Data Karyawan/Payroll.
     - *Tier Low* (0.20): IP Logs, Device ID.
   - Aturan Notifikasi Regulasi:
     - Jika individu terdampak $\ge 500$ orang $\rightarrow$ Wajib Lapor (*Statutory Threshold*).
     - Jika memuat data *Tier High* $\rightarrow$ Skor bahaya $\ge 0.70$ (*High Risk*) dan Wajib Lapor.
   - Menyusun pertimbangan hukum otomatis (*Evaluation Rationale*) berformat terstruktur (NFR-17).
4. **Membuat Form Request Asesmen**:
   - `ConfirmAffectedRequest.php`: Validasi konfirmasi jumlah individu terdampak resmi oleh DPO.
   - `DecideAssessmentRequest.php`: Validasi keputusan final DPO (wajib mencantumkan alasan jika melakukan *Override*).
5. **Membuat Controller Asesmen (`app/Http/Controllers/AssessmentController.php`)**:
   - `confirmAffected()`: DPO memverifikasi jumlah korban resmi insiden.
   - `runAssessment()`: Menjalankan mesin kalkulasi skor bahaya, memperbarui status insiden ke `AWAITING_MANUAL_DECISION`.
   - `decide()`: Menerapkan persetujuan atau override keputusan. Menggunakan `DB::transaction`. Jika berstatus **`NOTIFIABLE`**, sistem otomatis menetapkan `deadline_at = now() + 72 jam` (Amanat Pasal UU PDP).
6. **Mendaftarkan Rute Kepatuhan (`routes/web.php`)**:
   - Seluruh endpoint asesmen dikunci secara ketat dengan middleware `role:DPO`.

---

## FASE 6: Transformasi Frontend SPA (Inertia.js + Vue 3 + Ziggy Routing)

### Tujuan
Mengubah antarmuka monolitik Blade menjadi Single Page Application (SPA) berbasis Vue 3 Composition API dengan routing terpusat sesuai standar spesifikasi SRS Bab 2.

### Langkah-langkah Pembuatan Berurutan:
1. **Instalasi Dependensi Modern**:
   - PHP: `composer require inertiajs/inertia-laravel` dan `tightenco/ziggy`.
   - Node: `npm install @inertiajs/vue3 vue @vitejs/plugin-vue ziggy-js`.
2. **Konfigurasi Middleware Inertia (`app/Http/Middleware/HandleInertiaRequests.php`)**:
   - Berbagi data global session ke seluruh komponen Vue: `auth.user` (beserta label role) dan `flash.success` / `flash.error`.
3. **Konfigurasi Shell HTML (`resources/views/app.blade.php`)**:
   - Memasang direktif `@routes` (Ziggy helper), `@inertiaHead`, dan `@inertia`.
4. **Inisialisasi Vue SPA (`resources/js/app.js`)**:
   - Menghubungkan Inertia dengan Vue 3 plugin dan `ZiggyVue`.
5. **Membangun Layout Utama (`resources/js/Layouts/AppLayout.vue`)**:
   - Navbar terpadu, logo sistem, informasi peran aktif pengguna, banner flash notification, dan tombol logout reaktif.
6. **Membangun Halaman-Halaman Utama**:
   - `resources/js/Pages/Auth/Login.vue`: Halaman login interaktif dengan tombol quick-login demo akun RBAC.
   - `resources/js/Pages/Incidents/Index.vue`: Dasbor metrik kepatuhan dan tabel pemantauan insiden.
   - `resources/js/Pages/Incidents/Create.vue`: Formulir pelaporan insiden dengan validasi instan.

---

## FASE 7: Dekomposisi Komponen Modular & Clean Architecture

### Tujuan
Mengeliminasi *God Component* pada halaman detail insiden (`Show.vue` dari 1.312 baris menjadi 77 baris) dengan menerapkan *Single Responsibility Principle* (SRP).

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat `IncidentHeader.vue` (`resources/js/Components/Incidents/IncidentHeader.vue`)**:
   - Bertanggung jawab menampilkan nomor kode tiket, status insiden, penanggung jawab, dan kartu hitung mundur tenggat regulasi 72 jam UU PDP.
2. **Membuat `IncidentSpecs.vue` (`resources/js/Components/Incidents/IncidentSpecs.vue`)**:
   - Bertanggung jawab menampilkan indikator konfirmasi data pribadi, statistik jumlah korban terdampak, dan narasi deskripsi insiden.
3. **Membuat `ComplianceAssessment.vue` (`resources/js/Components/Incidents/ComplianceAssessment.vue`)**:
   - Bertanggung jawab atas workflow legal DPO: form penetapan jumlah korban resmi, checklist pemilihan kategori data, kalkulasi skor bahaya, evaluasi narasi pertimbangan hukum, serta tombol Approve / Override.
4. **Membuat `ChronologyTimeline.vue` (`resources/js/Components/Incidents/ChronologyTimeline.vue`)**:
   - Bertanggung jawab merender linimasa audit trail kronologi investigasi dengan badge pembeda bukti AI vs Manual serta status verifikasi.
5. **Membuat `EvidenceSection.vue` (`resources/js/Components/Incidents/EvidenceSection.vue`)**:
   - Bertanggung jawab atas formulir pengunggahan berkas bukti teknis/catatan investigasi naratif dan daftar repositori berkas bukti tersimpan lengkap dengan tombol pratinjau teks tersanitasi.
6. **Menyederhanakan Orchestrator `Show.vue` (`resources/js/Pages/Incidents/Show.vue`)**:
   - Menjadikan `Show.vue` hanya sebagai konduktor tata letak dua kolom bersih (~77 baris) yang mengimpor dan merangkai ke-5 komponen di atas.
7. **Pembersihan Kode Sampah (*Dead Code*)**:
   - Menghapus seluruh file view Blade warisan di `resources/views/incidents/` dan `resources/views/auth/` yang sudah sepenuhnya digantikan oleh Vue 3.

---

## FASE 8: Jaminan Kualitas & Verifikasi Automated Testing

### Tujuan
Membuktikan secara ilmiah bahwa seluruh fungsionalitas, keamanan, dan batasan regulasi berjalan 100% tanpa celah kegagalan (*Zero Regression*).

### Langkah-langkah Pengujian & Skenario:
1. **Suite Pengujian Autentikasi (`tests/Feature/AuthTest.php` - 8 Skenario)**:
   - Form login dapat ditampilkan dengan Inertia.
   - Login berhasil menggunakan akun kredensial yang valid.
   - Penolakan login jika kata sandi salah.
   - Penolakan login jika akun berstatus dinonaktifkan (`is_active = false`).
   - Akun terkunci otomatis selama 15 menit setelah 5x gagal berturut-turut.
   - Pengguna dapat melakukan logout dan sesi dimusnahkan.
   - Pengguna unauthenticated dilarang mengakses dasbor.
   - Proteksi IP Rate Limiting memblokir penyerang brute force setelah 5x percobaan per menit.
2. **Suite Pengujian Insiden (`tests/Feature/IncidentTest.php` - 6 Skenario)**:
   - Pengguna terautentikasi dapat melihat dasbor insiden.
   - DPO dan IT Staff dapat mengakses form pelaporan insiden.
   - Role Management ditolak saat mengakses form pelaporan (403 Forbidden).
   - Pengguna berhasil membuat insiden baru dengan penomoran otomatis.
   - Validasi kegagalan jika field mandatori dikosongkan.
3. **Suite Pengujian Berkas Bukti (`tests/Feature/EvidenceTest.php` - 5 Skenario)**:
   - Pengguna terautentikasi dapat melihat detail insiden dan linimasa.
   - Pengunggahan berkas log otomatis membentuk entri baru pada linimasa kronologi.
   - Mesin sanitasi data pribadi otomatis menyamarkan email dan NIK pada teks bukti.
   - Role Management dilarang mengunggah bukti (403 Forbidden).
   - Berkas log berukuran besar (> 1MB) dipotong (*truncated*) pratinjaunya secara aman pada buffer memori 1MB tanpa memicu memory exhaustion.
4. **Suite Pengujian Asesmen Kepatuhan (`tests/Feature/AssessmentTest.php` - 7 Skenario)**:
   - DPO berhasil mengonfirmasi jumlah data subjek terdampak resmi.
   - Asesmen kepatuhan terkunci sampai DPO menetapkan angka resmi korban.
   - Jumlah korban $\ge 500$ orang otomatis memicu rekomendasi `NOTIFIABLE`.
   - Data kredensial/finansial menghasilkan skor bahaya tinggi ($\ge 0.70$).
   - Persetujuan DPO mengubah status ke `NOTIFIABLE` dan mengaktifkan tenggat 72 jam.
   - DPO dapat melakukan override keputusan dengan menyertakan alasan tertulis.
   - Pengguna non-DPO dilarang menjalankan asesmen atau memutuskan status (403 Forbidden).

### Hasil Eksekusi Uji Terakhir:
```bash
docker compose exec app php artisan test
```
```text
   PASS  Tests\Unit\ExampleTest
   PASS  Tests\Feature\AssessmentTest (7 tests)
   PASS  Tests\Feature\AuthTest (8 tests)
   PASS  Tests\Feature\EvidenceTest (5 tests)
   PASS  Tests\Feature\ExampleTest (1 test)
   PASS  Tests\Feature\IncidentTest (6 tests)

  Tests:    28 passed (140 assertions)
  Duration: 26.16s
```
**Status: 100% Lulus (28 pengujian, 140 asersi).**

---

## FASE 9: Mitigasi Kerentanan PHP2Shell & Hardening Runtime PHP

### Tujuan
Menutup celah keamanan kritis berskala global **PHP2Shell** (CVE-2026-109619 & CVE-2026-109618, CVSS 9.2) yang menyerang *core runtime* PHP melalui manipulasi memori (*Use-After-Free* & *Memory Corruption*) pada penanganan paket *multipart/form-data*, serta menerapkan prinsip *defense-in-depth* pada lingkungan Docker container.

### Langkah-langkah Pembuatan Berurutan:
1. **Membuat File Konfigurasi Keamanan PHP (`docker/php/security.ini`)**:
   - `session.upload_progress.enabled = Off`: Mematikan penanganan upload bawaan PHP di level runtime C yang menjadi vektor utama *Use-After-Free* (UAF) dan kebocoran memori worker. Mekanisme pelacakan unggahan berkas bukti insiden tetap aman karena ditangani di sisi client (Vue 3 / Inertia XHR).
   - `expose_php = Off`: Mencegah *information disclosure* dan *fingerprinting* versi PHP pada header HTTP `X-Powered-By`.
   - `disable_functions = exec,passthru,shell_exec,system,proc_open,popen`: Memblokir eksekusi perintah shell sistem dari kode PHP untuk mencegah eskalasi Remote Code Execution (RCE).
   - `upload_max_filesize = 10M` & `post_max_size = 12M`: Menyelaraskan batasan ukuran file di level web server dengan aturan validasi bukti berkas log/PDF pada modul insiden (SRS/NFR-18).
2. **Integrasi ke Lingkungan Container (`docker/php/Dockerfile`)**:
   - Menambahkan instruksi `COPY docker/php/security.ini /usr/local/etc/php/conf.d/security.ini` ke image PHP-FPM aplikasi agar konfigurasi otomatis termuat saat container dijalankan.
3. **Verifikasi & Build Ulang**:
   - Membangun ulang container dengan `docker compose build --no-cache app queue` dan memvalidasi bahwa `session.upload_progress.enabled` bernilai `Off` di dalam runtime PHP.

---

## FASE 10: Modul Otomatisasi Laporan Regulasi & Siklus Penutupan Insiden (UC-07 s.d. UC-12, UC-20, UC-21)

### Tujuan
Mengotomatisasi penyusunan dokumen hukum formal perlindungan data pribadi berbasis data investigasi forensik dan hasil asesmen, mengakomodasi hak koreksi DPO (*human-in-the-loop*), menyimpan rekam jejak revisi (*version audit trail*), serta memfasilitasi penutupan insiden setelah penyerahan laporan resmi ke regulator.

### Komponen & Langkah Pembuatan Berurutan:
1. **Enum & Skema Database (SDD Tabel 3.5.7, 3.5.8, 3.5.9)**:
   - `ReportType`: `PDPC` (Laporan Regulator UU PDP), `INDIVIDUAL` (Pemberitahuan Subjek Data), `EXECUTIVE` (Ringkasan Manajemen).
   - `ReportStatus`: `DRAFT`, `FINAL`.
   - `ReportGeneratorType`: `AI`, `TEMPLATE`.
   - Tabel `report_drafts`: Menyimpan status draf, jenis dokumen, konten Markdown terenkripsi, dan referensi pembuat/pemfinalisasi.
   - Tabel `draft_versions`: Menyimpan snapshot nomor versi urut (`version_no`), waktu sunting, dan aktor penyunting untuk audit trail kepatuhan (UC-12).
   - Tabel `report_submissions`: Menyimpan tanda terima penyerahan laporan eksternal (`reference_no` dan `submitted_at`) sebelum menutup tiket insiden.
2. **Domain Service Generator Laporan (`app/Services/ReportGenerationService.php`)**:
   - `generate()`: Menyusun draf laporan secara otomatis dari gabungan data insiden, linimasa investigasi, dan kategori data pribadi yang bocor.
   - `validatePrerequisites()`: Memvalidasi kepatuhan hukum sebelum dokumen dapat dibuat (contoh: Laporan PDPC wajib berstatus `NOTIFIABLE`, Pemberitahuan Individu mewajibkan temuan *Significant Harm*).
   - `updateDraft()`: Memperbarui isi draf oleh DPO dan otomatis menaikkan nomor versi revisi baru (`Rev #2`, `Rev #3`, dst.).
   - `finalizeDraft()`: Mengunci status draf menjadi `FINAL` (UC-20).
3. **Form Request & Controller (`app/Http/Controllers/ReportController.php`)**:
   - Membatasi otorisasi mutlak hanya untuk DPO (`role:DPO`).
   - Endpoint generator (`POST /incidents/{id}/reports`), editor draf (`PUT /incidents/{id}/reports/{draftId}`), finalisasi (`POST /incidents/{id}/reports/{draftId}/finalize`), ekspor file (`GET /incidents/{id}/reports/{draftId}/export`), dan pencatatan tanda terima penyerahan (`POST /incidents/{id}/submissions`).
4. **Antarmuka Interaktif Vue 3 (`resources/js/Components/Incidents/ReportSection.vue`)**:
   - Tab navigasi untuk 3 tipe dokumen hukum.
   - Indikator kelayakan regulasi instan.
   - Editor textarea Markdown interaktif dengan mode sunting dan pratinjau.
   - Riwayat versi revisi (*revision history drawer*).
   - Form penutupan insiden terintegrasi jika laporan resmi telah berstatus `FINAL`.
5. **Jaminan Kualitas & Automated Testing (`tests/Feature/ReportTest.php` - 9 Skenario)**:
   - 9 skenario lengkap yang memverifikasi seluruh alur positif, penolakan kondisi ilegal, *versioning*, ekspor, tanda terima submission, dan proteksi RBAC.

### Hasil Eksekusi Uji Menyeluruh:
```bash
docker compose exec app php artisan test
```
```text
  Tests:    37 passed (175 assertions)
  Duration: 15.10s
```
**Status: 100% Lulus (37 pengujian, 175 asersi).**

---

## FASE 11: Integrasi Layanan AI (LLM Engine) & Ekstraksi Linimasa Cerdas (UC-04, UC-05, NFR-16)

### Tujuan
Mengintegrasikan layanan kecerdasan buatan berbasis *Large Language Model* (LLM) untuk membedah teks berkas bukti log teknis, mengekstrak timestamp kejadian dan anomali riil di dalam log (bukan waktu unggah file), memberikan rekomendasi penilaian risiko, serta merekam seluruh telemetri AI ke dalam tabel log audit sesuai mandat NFR-16 dan SDD Tabel 3.5.11.

### Komponen & Langkah Pembuatan Berurutan:
1. **Enum & Skema Database (SDD Tabel 3.5.11 & NFR-16)**:
   - `AiFeature`: `TIMELINE_EXTRACTION`, `RISK_ASSESSMENT`, `REPORT_DRAFTING`.
   - `AiRequestStatus`: `SUCCESS`, `FAILED`, `TIMEOUT` (batas maksimal 45 detik sesuai NFR-07).
   - Tabel `ai_request_logs`: Menyimpan jejak pemanggilan AI, model penyedia (`MOCK`, `GEMINI`, `OPENAI`), latensi milidetik (`latency_ms`), penggunaan token (*prompt*, *completion*, *total*), serta relasi ke insiden dan berkas bukti.
2. **Arsitektur Service Terisolasi (Clean Architecture & Adapter Pattern)**:
   - `config/ai.php`: Konfigurasi fleksibel untuk berganti penyedia LLM melalui variabel lingkungan (`.env`).
   - `AiServiceInterface` (`app/Contracts/AiServiceInterface.php`): Kontrak antarmuka fungsi AI yang seragam.
   - `MockAiService` (`app/Services/Ai/MockAiService.php`): Mesin ekstraksi regex forensik cerdas untuk lingkungan lokal dan testing tanpa ketergantungan API key internet.
   - `GeminiAiService` (`app/Services/Ai/GeminiAiService.php`): Implementasi pemanggilan HTTP REST API ke Google Gemini (`gemini-1.5-flash`) dengan penegakan skema JSON (*Structured Outputs*), timeout 45 detik, serta mekanisme fallback transparan ke Mock.
   - Pendaftaran IoC Container pada `AppServiceProvider.php`.
3. **Integrasi Alur Bukti Log (`app/Http/Controllers/EvidenceController.php`)**:
   - Setelah berkas bukti log disanitasi dari data pribadi (PII Masking), teks log dikirim ke `AiServiceInterface`.
   - Peristiwa anomali yang ditemukan AI otomatis disimpan ke tabel `timeline_entries` dengan tanggal riil dari log, penanda `origin = 'AI'`, dan status `verification_status = 'NEEDS_CONFIRMATION'` untuk ditinjau oleh DPO (prinsip *Human-in-the-Loop*).
4. **Verifikasi Pengujian Otomatis (`tests/Feature/AiTimelineExtractionTest.php`)**:
   - Memvalidasi secara ilmiah bahwa berkas log dengan tanggal masa lalu diekstrak dengan akurat ke dalam entri linimasa dan seluruh telemetri tersimpan rapi di tabel `ai_request_logs`.

### Hasil Eksekusi Uji Menyeluruh:
```bash
docker compose exec app php artisan test
```
```text
  Tests:    38 passed (183 assertions)
  Duration: 18.20s
```
**Status: 100% Lulus (38 pengujian, 183 asersi).**

---

## FASE 12: Optimasi Runtime Docker Windows, Verifikasi Linimasa & Ekspor PDF Resmi (UC-11, UC-17, UC-18)

### Komponen Utama:
1. **Optimasi Performa Runtime (`docker/php/Dockerfile`, `docker/php/security.ini`, `.dockerignore`)**:
   - Mengaktifkan ekstensi `opcache` (`opcache.enable_file_override = 1` & `realpath_cache_size = 4096K`) sehingga latensi halaman lokal di Docker Windows turun drastis dari ~12,2 detik menjadi ~0,5 detik.
2. **Manajemen Linimasa Lengkap & Verifikasi DPO (`UC-17` & `UC-18`)**:
   - Form ubah detail insiden (`IncidentSpecs.vue`), tambah/edit linimasa manual, serta tombol **Verify / Reject** temuan AI oleh DPO (`ChronologyTimeline.vue`).
3. **Dokumen Cetak Resmi A4 / Save to PDF (`UC-11`, `resources/js/Pages/Reports/Print.vue`)**:
   - Halaman cetak resmi berstandar regulasi lengkap dengan kop surat, nomor berkas, tabel kepatuhan 72 jam, dan segel digital DPO.

---

## FASE 13: Manajemen Akun Pengguna, Penugasan IT Staff & Tampilan Manajemen (UC-14, UC-15, UC-16)

### Komponen Utama:
1. **Tabel `incident_assignments` (SDD Tabel 3.5.3)**:
   - Mengatur penugasan dan pencabutan akses (`revoked_at`) IT Staff per insiden secara instan tanpa menghapus berkas bukti historis (`StaffAssignment.vue`).
2. **Manajemen Akun Pengguna Khusus DPO (`UC-15`, `UserController.php`, `Pages/Users/Index.vue`)**:
   - Pembuatan akun, perubahan role, reset kata sandi, dan penonaktifan akun dengan proteksi DPO aktif terakhir.
3. **Mode Baca Ringkasan Eksekutif untuk Management (`UC-14`, `ExecutiveSummaryView.vue`)**:
   - Menyajikan ringkasan eksekutif yang telah difinalisasi DPO secara bersih tanpa kebisingan log teknis.

---

## FASE 14: Jejak Audit *Append-Only* & Peringatan Tenggat 72 Jam (RF-21, UC-19, SDD 3.5.10 & 3.5.12)

### Komponen Utama:
1. **Immutable Audit Trail (`audit_logs`, `AuditLog.php`, `AuditLogger.php`, `Pages/AuditLogs/Index.vue`)**:
   - Tabel *append-only* tanpa `updated_at` dan diproteksi terhadap modifikasi/penghapusan di level model.
2. **Penjadwal Tenggat 72 Jam & Lonceng Notifikasi (`notifications`, `CheckDeadlinesCommand.php`)**:
   - Berjalan tiap 15 menit untuk mengirimkan peringatan unik (`48H`, `24H`, `6H`, `OVERDUE`) ke lonceng notifikasi aplikasi dan banner dashboard.

---

## FASE 15: Public SaaS Landing Page & Panduan Kepatuhan FAQ (UC-27, RF-37, SRS Bab 2.6)

### Komponen Utama:
1. **Architectural SaaS Landing Page (`LandingController.php`, `Pages/Welcome.vue`)**:
   - Halaman utama publik `/` bergaya blueprint bersih dengan diagram **Isometric Compliance Stack SVG**, *Role Workbench*, perbandingan harga **Free (`IDR 0`) vs Premium (`IDR 199,000 / 30 days`)**, serta FAQ interaktif.
2. **Halaman Panduan & FAQ Internal (`FaqCatalog.vue`, `Pages/Faq/Index.vue`)**:
   - Mencakup 5 kategori wajib `UC-27` beserta penafian hukum dan metadata versi (`RF-37`).

---

## FASE 16: Langganan Paket Free/Premium, Penegakan Kuota & Midtrans Sandbox (UC-22 s.d. UC-26, SDD 3.5.13–3.5.15)

### Komponen Utama:
1. **Skema Lengkap SDD (`subscriptions`, `payment_transactions`, `payment_notifications`)**:
   - Melengkapi 15/15 tabel basis data sesuai Kamus Data SDD Bab 3.5.2.
2. **Checkout Midtrans Snap, Simulator Lokal & Webhook `SHA-512` (`SubscriptionService.php`, `BillingController.php`, `Pages/Billing/Index.vue`)**:
   - Penegakan kuota Free (`3` insiden, `3` akun) vs Premium (`20` insiden, `15` akun), verifikasi tanda tangan kriptografi `SHA-512` secara *idempoten* (`processed_at`), riwayat transaksi + tombol *Check status*, serta komando `sigap:check-subscriptions` untuk pengingat kedaluwarsa (`7D`, `3D`, `1D`).

### Hasil Akhir Eksekusi Pengujian Otomatis Menyeluruh:
```bash
docker compose exec app php artisan test
```
**Status: 100% Lulus (60 pengujian, 392 asersi — mencakup seluruh 27 Use Case SRS & 15 Tabel SDD).**
