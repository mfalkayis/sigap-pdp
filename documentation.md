# Dokumentasi Teknis: Modul Autentikasi & RBAC (Fase 2)
**Aplikasi:** SiGAP-PDP  
**Dokumen Acuan:** SDD Bab 3.4 (Tabel 3.4.3), SDD Bab 3.5 (Tabel 3.5.1), SRS UC-01 & UC-02  
**Branch:** `feature/auth-rbac`  

---

## 1. Latar Belakang & Tujuan
Pada tahapan ini, kita mengimplementasikan sistem **Autentikasi Pengguna** dan **Role-Based Access Control (RBAC)**.
Tujuannya adalah:
1. Mengamankan aplikasi agar hanya pengguna terdaftar yang dapat masuk.
2. Membedakan wewenang dan tampilan antarmuka antara 3 peran utama sesuai dokumen SDD:
   - **DPO (Data Protection Officer)**: Penanggung jawab penuh insiden, penilaian risiko, dan pelaporan PDPA.
   - **IT Staff**: Petugas teknis yang mengunggah bukti dan memverifikasi timeline kejadian.
   - **Management**: Eksekutif yang meninjau ringkasan dampak dan kepatuhan.
3. Menerapkan aturan keamanan (Security Requirements):
   - Akun nonaktif (`is_active = false`) dilarang masuk.
   - Akun dikunci sementara 15 menit jika gagal login 5 kali berturut-turut (`locked_until`).

---

## 2. Alur Kerja (Bagaimana File-File Ini Saling Terhubung)

```text
Pengguna Mengisi Form Login (login.blade.php)
                │
                ▼ (POST /login)
         routes/web.php
                │
                ▼
  AuthController@login
    ├── 1. Validasi format email & password
    ├── 2. Cek apakah akun sedang terkunci (locked_until di User.php)
    ├── 3. Cek kecocokan password Hash::check
    │      └── Jika salah: naikkan failed_attempts (kunci jika >= 5)
    ├── 4. Cek keaktifan akun (is_active di User.php)
    ├── 5. Reset failed_attempts = 0 dan buat sesi login (Auth::login)
    └── 6. Redirect ke /dashboard
                │
                ▼ (GET /dashboard)
    EnsureUserHasRole Middleware (Memastikan Role Sesuai)
                │
                ▼
       dashboard.blade.php (Menampilkan UI Berdasarkan Role User)
```

---

## 3. Rincian dan Fungsi dari 11 File yang Dibuat / Diubah

Berikut penjelasan detail mengapa file-file ini dibuat/diubah dan fungsinya di Laravel:

### A. Lapisan Struktur Database & Tipe Data

#### 1. `app/Enums/UserRole.php` *(File Baru)*
- **Apa ini?** Enum PHP (tipe data dengan pilihan nilai tetap).
- **Mengapa dibuat?** Untuk mencegah kesalahan penulisan (*typo*) nama role dalam kode (misalnya menulis `'dpo'` atau `'admin'` yang tidak ada di SDD). Nilai dikunci ke: `DPO`, `IT_STAFF`, dan `MANAGEMENT`.
- **Fungsi tambahan:** Memiliki fungsi `label()` untuk menampilkan teks ramah pembaca di tampilan (contoh: "Data Protection Officer").

#### 2. `database/migrations/0001_01_01_000000_create_users_table.php` *(Dimodifikasi)*
- **Apa ini?** Skrip migrasi untuk mendefinisikan struktur tabel `users` di database MySQL.
- **Perubahan yang dilakukan:** Menambahkan 4 kolom spesifik dari **Tabel 3.5.1 SDD**:
  - `role`: Menyimpan peran user (`DPO`, `IT_STAFF`, `MANAGEMENT`).
  - `is_active`: Boolean penanda akun aktif/nonaktif (default `true`).
  - `failed_attempts`: Angka penghitung kegagalan login berturut-turut (default `0`).
  - `locked_until`: Waktu berakhirnya masa penguncian akun 15 menit (default `null`).

#### 3. `database/factories/UserFactory.php` *(Dimodifikasi)*
- **Apa ini?** Pabrik (*factory*) pembuat data palsu (*fake data*) untuk pengujian otomatis.
- **Perubahan yang dilakukan:** Memberikan nilai bawaan untuk kolom baru (`role => IT_STAFF`, `is_active => true`, `failed_attempts => 0`) agar proses testing nantinya tidak error akibat kolom kosong.

#### 4. `database/seeders/DatabaseSeeder.php` *(Dimodifikasi)*
- **Apa ini?** Pengisi data awal ke database (*database seeder*).
- **Perubahan yang dilakukan:** Memasukkan 3 akun uji coba resmi dengan password default `password123`:
  - `dpo@sigap.test` (Role: DPO)
  - `itstaff@sigap.test` (Role: IT Staff)
  - `management@sigap.test` (Role: Management)

---

### B. Lapisan Logika Model & Keamanan (Backend)

#### 5. `app/Models/User.php` *(Dimodifikasi)*
- **Apa ini?** Representasi objek PHP dari tabel `users` (Eloquent ORM).
- **Perubahan yang dilakukan:**
  - Menambahkan kolom baru ke daftar `$fillable` agar bisa disimpan secara aman.
  - Menambahkan `$casts`: Mengubah kolom `role` otomatis menjadi enum `UserRole`, dan `locked_until` menjadi objek tanggal/waktu.
  - Menambahkan helper method agar kode di Controller & Blade sangat mudah dibaca:
    - `$user->isDpo()` : Mengembalikan true jika perannya DPO.
    - `$user->isItStaff()` : Mengembalikan true jika perannya IT Staff.
    - `$user->isManagement()` : Mengembalikan true jika perannya Management.
    - `$user->isLocked()` : Memeriksa apakah akun masih dalam status terkunci 15 menit.

#### 6. `app/Http/Middleware/EnsureUserHasRole.php` *(File Baru)*
- **Apa ini?** Middleware (lapisan pemeriksa keamanan HTTP request sebelum masuk ke Controller).
- **Mengapa dibuat?** Untuk mencegah pengguna biasa membuka menu yang bukan haknya (misalnya IT Staff mencoba mengakses menu hapus akun atau finalisasi DPO).
- **Cara kerjanya:** Jika role user tidak ada dalam daftar yang diizinkan pada suatu rute, sistem otomatis membatalkan request dan melempar error **HTTP 403 Forbidden**.

#### 7. `bootstrap/app.php` *(Dimodifikasi)*
- **Apa ini?** Pusat konfigurasi runtime Laravel 11.
- **Perubahan yang dilakukan:** Mendaftarkan middleware `EnsureUserHasRole` dengan alias `'role'`. Dengan begitu, kita bisa memproteksi rute cukup dengan menulis:
  ```php
  Route::middleware(['auth', 'role:DPO'])->group(...);
  ```

---

### C. Lapisan Pengendali Alur (Controller & Routing)

#### 8. `app/Http/Controllers/AuthController.php` *(File Baru)*
- **Apa ini?** Controller yang mengatur alur login dan logout.
- **Fungsi di dalamnya:**
  - `showLoginForm()`: Menampilkan halaman login.
  - `login()`:
    1. Memvalidasi format email dan password.
    2. Mengecek apakah akun sedang terkunci (`locked_until`).
    3. Mengecek kecocokan password. Jika salah, nilai `failed_attempts` dinaikkan (+1). Jika sudah mencapai 5x salah berturut-turut, sistem menyetel `locked_until = now() + 15 menit`.
    4. Mengecek keaktifan akun (`is_active`). Jika akun dinonaktifkan DPO, login ditolak.
    5. Jika semua valid, mereset counter gagal menjadi 0 dan meregenerasi sesi login untuk mencegah serangan *Session Fixation*.
  - `logout()`: Menghapus sesi login dan mengarahkan kembali ke halaman login.

#### 9. `routes/web.php` *(Dimodifikasi)*
- **Apa ini?** File pemetaan URL aplikasi web.
- **Perubahan yang dilakukan:**
  - `GET /login` -> Menampilkan form login (hanya bisa dibuka jika belum login).
  - `POST /login` -> Memproses login.
  - `POST /logout` -> Memproses logout (hanya jika sudah login).
  - `GET /dashboard` -> Menampilkan halaman dashboard (hanya jika sudah login).
  - `GET /` -> Otomatis mengarahkan ke `/dashboard` jika sudah login, atau ke `/login` jika belum.

---

### D. Lapisan Antarmuka Pengguna (Views)

#### 10. `resources/views/auth/login.blade.php` *(File Baru)*
- **Apa ini?** Template antarmuka Blade untuk form login.
- **Fitur di dalamnya:**
  - Desain modern bernuansa *dark mode* sesuai tema sistem keamanan siber (*cybersecurity/PDP*).
  - Menampilkan pesan error validasi jika email/password salah.
  - Menyediakan 3 tombol chip bantuan (**DPO**, **IT Staff**, **Management**) untuk mempermudah pengisian akun uji coba tanpa perlu mengetik ulang saat testing.

#### 11. `resources/views/dashboard.blade.php` *(File Baru)*
- **Apa ini?** Halaman dashboard utama setelah login berhasil.
- **Fitur di dalamnya:**
  - Menampilkan nama dan badge peran (`DPO`, `IT Staff`, atau `Management`).
  - Mengadaptasi konten menu dan penjelasan hak akses secara dinamis sesuai peran pengguna yang sedang aktif (`@if(auth()->user()->isDpo())`).
  - Tombol **Keluar (Logout)** untuk mengakhiri sesi.

---

## 4. Akun Uji Coba (Credentials)

| Peran | Email | Kata Sandi | Wewenang Utama |
| :--- | :--- | :--- | :--- |
| **DPO** | `dpo@sigap.test` | `password123` | Akses penuh, penilaian AI, override, penugasan staf, finalisasi |
| **IT Staff** | `itstaff@sigap.test` | `password123` | Unggah bukti teknis (log/narasi), verifikasi timeline insiden |
| **Management** | `management@sigap.test` | `password123` | Membaca ringkasan eksekutif dan status kepatuhan insiden |

---

## 5. Ringkasan Kesimpulan Fase 2
Perubahan di modul ini membentuk satu kesatuan ekosistem **Autentikasi & RBAC** yang utuh dari database, model, middleware, controller, hingga tampilan. Semua rancangan ini bersumber langsung dari dokumen **SRS** dan **SDD** yang sudah kamu susun sebelumnya.

---

# Dokumentasi Teknis: Modul Inti Insiden & Dasbor Kepatuhan (Fase 3)
**Aplikasi:** SiGAP-PDP  
**Dokumen Acuan:** SRS Bab 1.3 (Ketentuan Bahasa Inggris), SRS Bab 2.7 (Aturan Bisnis Insiden), SDD Bab 3.5 (Tabel 3.5.2), SDD Bab 3.4 (Tabel 3.4.3), UC-03 & UC-13  
**Branch:** `feature/incident-management`  

---

## 1. Latar Belakang & Spesifikasi Bahasa
Sesuai batasan sistem pada **SRS Bagian 2.5 Nomor 5** (*"Seluruh antarmuka, label, dan skema basis data menggunakan Bahasa Inggris"*), seluruh antarmuka Login, Dasbor Insiden, formulir pelaporan, dan pesan status disajikan dalam **Bahasa Inggris formal (Enterprise Grade)** tanpa elemen visual kekanak-kanakan (anti *AI slop*).

---

## 2. File-File yang Dibuat / Disesuaikan pada Fase 3

### A. Lapisan Struktur Database & Enum
1. **`app/Enums/IncidentStatus.php`**:
   Mendefinisikan siklus hidup insiden:
   - `UNDER_ASSESSMENT`: Insiden baru dicatat, pengumpulan bukti dan analisis awal sedang berjalan.
   - `AWAITING_MANUAL_DECISION`: Rekomendasi risiko AI siap dikonfirmasi oleh DPO.
   - `NOTIFIABLE`: Wajib lapor ke regulator dalam tenggat waktu 72 jam (karena $\ge 500$ individu atau dampak bahaya signifikan).
   - `NOT_NOTIFIABLE`: Tidak wajib lapor ke regulator; ditangani internal.
   - `COMPLETED`: Insiden resmi ditutup setelah laporan difinalisasi.
   - `LOGGED_NO_PERSONAL_DATA`: Insiden keamanan siber biasa tanpa keterlibatan data pribadi.
2. **`app/Enums/PersonalDataInvolvement.php`**:
   Mendefinisikan keterlibatan data pribadi: `YES`, `NO`, `UNSURE`.
3. **`database/migrations/2026_10_18_090320_create_incidents_table.php`**:
   Menciptakan tabel `incidents` dengan nomor tiket unik (`code`), waktu deteksi (`discovered_at`), sistem terdampak (`affected_system`), estimasi dan konfirmasi individu terdampak, tenggat waktu 72 jam (`deadline_at`), dan relasi kunci asing ke `users`.

### B. Lapisan Model Eloquent
4. **`app/Models/Incident.php`**:
   - Menghubungkan insiden ke pembuat (`creator`) dan DPO yang mengonfirmasi (`confirmer`).
   - `generateNextCode()`: Otomatis menghasilkan nomor tiket urut format `INC-YYYY-001`, `INC-YYYY-002`, dst.
   - `remainingHours()`: Menghitung sisa waktu menuju tenggat notifikasi 72 jam.
   - `isDeadlineApproaching()`: Penanda kritis jika waktu tersisa $< 24\text{ jam}$.
5. **`app/Models/User.php`**:
   Menambahkan relasi balik `createdIncidents()` dan `confirmedIncidents()`.

### C. Lapisan Controller & Routing
6. **`app/Http/Controllers/IncidentController.php`**:
   - `index()`: Mengumpulkan 4 metrik kepatuhan PDP dan daftar insiden aktif untuk Dasbor (UC-13).
   - `create()` & `store()`: Menampilkan dan memproses formulir pelaporan insiden baru dengan nomor tiket otomatis (UC-03).
7. **`routes/web.php`**:
   Menghubungkan `/dashboard` dan `/incidents` ke `IncidentController`, serta memproteksi form pelaporan insiden hanya untuk peran `DPO` dan `IT_STAFF`.

### D. Lapisan Antarmuka (Views)
8. **`resources/views/incidents/index.blade.php`**:
   Dasbor Kepatuhan bergaya *Clean Light Mode* dengan 4 kartu metrik kepatuhan PDP, tabel insiden aktif, indikator status titik warna (*status dot indicator*), dan penanda sisa jam notifikasi.
9. **`resources/views/incidents/create.blade.php`**:
   Formulir pencatatan insiden baru berbahasa Inggris yang bersih dan terstruktur.
10. **`resources/views/auth/login.blade.php`**:
    Halaman masuk sistem yang diselaraskan ke tema Clean Light Mode dan Bahasa Inggris formal.

---

# Dokumentasi Teknis: Modul Unggah Bukti & Linimasa Kronologi (Fase 4)
**Aplikasi:** SiGAP-PDP  
**Dokumen Acuan:** SDD Bab 3.4 (Tabel 3.4.4 & 3.4.5), SDD Bab 3.5 (Tabel 3.5.2 & 3.5.3), SRS UC-04, UC-05, & NFR-18  
**Branch:** `feature/incident-details-evidence`  

---

## 1. Latar Belakang & Kebutuhan Regulasi
Sesuai amanat **UU PDP No. 27 Tahun 2022** dan panduan teknis pelaporan insiden:
1. **Digital Chain of Custody (Rantai Bukti Digital)**: Setiap berkas bukti (*server log*, *database dump*, tangkapan layar) atau catatan narasi investigasi forensik harus terdokumentasi rapi lengkap dengan siapa yang mengunggah, ukuran berkas, dan stempel waktu (*timestamp*).
2. **Linimasa Kronologi Kejadian (Incident Timeline)**: Rekonstruksi urutan peristiwa dari waktu insiden pertama kali terdeteksi, eskalasi, hingga tindakan penanggulangan harus tersusun kronologis (UC-05).
3. **Sanitasi Data Pribadi Otomatis (NFR-18)**: Sebelum berkas log atau narasi disimpan dan dianalisis lebih lanjut (termasuk oleh modul AI di fase berikutnya), sistem secara otomatis menyamarkan (*masking*) data pribadi seperti alamat email (`u***@domain.com`) dan deretan angka identitas kependudukan/nomor telepon (`3201******01`) untuk mencegah kebocoran data sekunder di dalam sistem.

---

## 2. Rincian dan Fungsi File yang Dibuat / Diubah pada Fase 4

### A. Lapisan Struktur Database & Enum
1. **`app/Enums/EvidenceType.php`**:
   Mengunci tipe bukti: `LOG` (berkas log/audit trail) dan `NARRATIVE` (catatan/observasi investigator).
2. **`app/Enums/TimelineOrigin.php`**:
   Menandai sumber asal entri kronologi: `MANUAL` (dibuat petugas) atau `AI` (dihasilkan otomatis oleh ekstraksi LLM).
3. **`app/Enums/TimelineVerificationStatus.php`**:
   Menandai validitas entri: `PENDING` (menunggu verifikasi), `VERIFIED` (terverifikasi valid), dan `REJECTED` (ditolak).
4. **`database/migrations/2026_10_18_093437_create_evidences_table.php`**:
   Membuat tabel `evidences` (Tabel 3.5.2 SDD) menyimpan path berkas, konten asli, konten tersanitasi (`masked_content`), ukuran byte, serta relasi ke `incidents` dan `users`.
5. **`database/migrations/2026_10_18_093459_create_timeline_entries_table.php`**:
   Membuat tabel `timeline_entries` (Tabel 3.5.3 SDD) menyimpan waktu kejadian (`event_time`), deskripsi, sumber rujukan bukti (`evidence_id`), asal pembuatan, dan status verifikasi.

### B. Lapisan Model Eloquent
6. **`app/Models/Evidence.php`**:
   Model berkas bukti dengan relasi ke `incident` dan `uploader` (User).
7. **`app/Models/TimelineEntry.php`**:
   Model entri kronologi dengan relasi ke `incident`, `evidence`, dan `updater` (User).
8. **`app/Models/Incident.php`**:
   Menambahkan relasi `evidences()` (hasMany urut dari bukti terbaru) dan `timelineEntries()` (hasMany urut kronologis menaik).

### C. Lapisan Controller & Routing
9. **`app/Http/Controllers/EvidenceController.php`**:
   - Menangani penyimpanan bukti via `store()` (UC-04).
   - Menjalankan regex masking otomatis via `maskPersonalData()` (NFR-18).
   - Otomatis mencatat entri kronologi awal ke `timeline_entries` saat bukti baru diunggah.
10. **`app/Http/Controllers/IncidentController.php`**:
    Menambahkan method `show(int $id)` untuk memuat insiden beserta relasi pembuat, berkas bukti, dan kronologi linimasa (UC-04 & UC-05).
11. **`routes/web.php`**:
    - `GET /incidents/{id}`: Menampilkan detail insiden (dapat diakses DPO, IT Staff, Management).
    - `POST /incidents/{id}/evidence`: Unggah bukti (diproteksi khusus DPO dan IT Staff via middleware `role:DPO,IT_STAFF`).

### D. Lapisan Antarmuka (Views)
12. **`resources/views/incidents/show.blade.php`**:
    Halaman detail insiden berstandar *Clean Enterprise Light Mode*:
    - Banner indikator tenggat 72 jam regulasi UU PDP.
    - Kartu spesifikasi insiden & konteks deskripsi.
    - Linimasa kronologi visual dengan penanda asal (*Manual* vs *AI Assisted*) dan status verifikasi (*Verified* vs *Pending*).
    - Formulir unggah bukti interaktif dengan *switch toggle* antara Server Log dan Narasi.
    - Repositori rantai bukti digital (*Chain of Custody*) dilengkapi pratinjau konten tersanitasi (*masked preview*).
13. **`resources/views/incidents/index.blade.php`**:
    Memperbarui tabel dasbor dengan kolom *Action* dan link langsung dari nomor tiket ke halaman detail insiden.

### E. Lapisan Pengujian Otomatis (Feature Tests)
14. **`tests/Feature/EvidenceTest.php`**:
    Memvalidasi 4 skenario fungsional dan keamanan:
    1. Akses halaman detail dan linimasa oleh pengguna terautentikasi.
    2. Unggah bukti berkas log oleh DPO dan otomatisasi entri kronologi.
    3. Sanitasi otomatis data pribadi (NFR-18) pada teks bukti.
    4. Pencegahan peran Management mengunggah bukti (RBAC 403 Forbidden).

---

# Dokumentasi Teknis: Modul Asesmen Kepatuhan & Penilaian Bahaya Signifikan (Fase 5)
**Aplikasi:** SiGAP-PDP  
**Dokumen Acuan:** SDD Bab 3.4 (Tabel 3.4.6), SDD Bab 3.5 (Tabel 3.5.6), SRS UC-06, UC-07, UC-17, Aturan Bisnis 2.7.1 & 2.7.2  
**Branch:** `feature/notifiability-assessment`  

---

## 1. Latar Belakang & Kebutuhan Regulasi
Sesuai amanat **UU PDP No. 27 Tahun 2022 Pasal 46** dan panduan kepatuhan PDPA:
1. **Konfirmasi Jumlah Terdampak (UC-17 & Aturan 2.7.1)**:
   - Jumlah individu terdampak yang digunakan pada aturan ambang batas wajib lapor ($\ge 500$ orang) hanya boleh berasal dari nilai yang telah diverifikasi dan dikonfirmasi resmi oleh DPO (`confirmed_affected`).
   - Asesmen kepatuhan terkunci sampai DPO menetapkan angka terkonfirmasi ini.
2. **Kalkulasi Bahaya Signifikan (*Significant Harm Scoring* - Aturan 2.7.2)**:
   - Skala skor $0.00 - 1.00$ dengan pembagian kategori:
     - **High Risk ($0.70 - 1.00$)**: Melibatkan data sensitif (kredensial, finansial, NIK/nomor identitas bersama nama, rekam medis) yang berpotensi tinggi memicu kerugian finansial, pencurian identitas, atau ancaman keselamatan fisik. Otomatis direkomendasikan *Significant Harm*.
     - **Medium Risk ($0.40 - 0.69$)**: Memerlukan tinjauan cermat DPO.
     - **Low Risk ($0.00 - 0.39$)**: Risiko rendah terhadap hak subjek data.
3. **Keputusan DPO & Pemicu Tenggat 72 Jam (UC-07 & SRS Definisi 38)**:
   - DPO dapat menyetujui rekomendasi sistem (*Approved*) atau melakukan intervensi (*Overridden*) dengan mencantumkan alasan hukum tertulis.
   - Jika status akhir diputuskan **`NOTIFIABLE`**, sistem secara otomatis menetapkan `deadline_at = now() + 72 jam` dan menyalakan penghitung waktu mundur (*72-hour countdown timer*).

---

## 2. Rincian dan Fungsi File yang Dibuat / Diubah pada Fase 5

### A. Lapisan Struktur Database & Enum
1. **`app/Enums/AssessmentMethod.php`**: Pilihan mesin asesmen (`RULE`, `AI`).
2. **`app/Enums/HarmCategory.php`**: Kategori bahaya (`LOW`, `MEDIUM`, `HIGH`) beserta batas rentang skor.
3. **`app/Enums/AssessmentDecision.php`**: Jenis tindakan DPO (`APPROVED`, `OVERRIDDEN`).
4. **`database/migrations/2026_10_18_101500_create_assessments_table.php`**:
   Menciptakan tabel `assessments` (Tabel 3.5.6 SDD) untuk mencatat skor bahaya, alasan tertulis (*ai_reasoning* per NFR-17), kategori data yang dipertimbangkan (*data_considered*), status notifiability, dan audit keputusan DPO.

### B. Lapisan Model Eloquent & Logika Bisnis
5. **`app/Models/Assessment.php`**: Model Eloquent asesmen kepatuhan terhubung ke `Incident` dan `decidedBy` (User).
6. **`app/Models/Incident.php`**: Relasi `assessments()` dan `latestAssessment()`.
7. **`app/Services/AssessmentService.php`**: Mesin kalkulasi kepatuhan rule-based & analisis kategori data sensitif per SRS 2.7.2, menghasilkan skor desimal, kategori risiko, dan pertimbangan hukum tertulis (NFR-17).

### C. Lapisan Controller & Routing
8. **`app/Http/Controllers/AssessmentController.php`**:
   - `confirmAffected()`: DPO mengonfirmasi jumlah individu terdampak.
   - `runAssessment()`: Menjalankan mesin asesmen risiko dan mengalihkan status ke `AWAITING_MANUAL_DECISION`.
   - `decide()`: Menerapkan persetujuan atau override DPO, mengubah status ke `NOTIFIABLE`/`NOT_NOTIFIABLE`, dan mengaktifkan tenggat 72 jam (`deadline_at = now() + 72h`).
9. **`routes/web.php`**: Mendaftarkan rute asesmen yang dilindungi middleware `role:DPO`.

### D. Lapisan Antarmuka (Views)
10. **`resources/views/incidents/show.blade.php`**:
    Menambahkan Panel Asesmen Kepatuhan & Bahaya Signifikan:
    - Step 1: Form konfirmasi jumlah terdampak oleh DPO.
    - Step 2: Pemilihan kategori data sensitif dengan penanda tier risiko.
    - Step 3: Kartu visual skor bahaya, status rekomendasi sistem, kotak narasi pertimbangan hukum, dan tombol aksi DPO (*Approve* / *Override*).

### E. Lapisan Pengujian Otomatis (Feature Tests)
11. **`tests/Feature/AssessmentTest.php`**:
    Memvalidasi 7 skenario fungsional:
    1. Konfirmasi individu terdampak oleh DPO.
    2. Pencegahan asesmen sebelum angka terkonfirmasi diisi.
    3. Evaluasi ambang 500+ otomatis memicu rekomendasi `NOTIFIABLE`.
    4. Evaluasi data kredensial/finansial menghasilkan skor $\ge 0.70$ (*High Risk*).
    5. Persetujuan DPO memicu status `NOTIFIABLE` dan aktivasi tenggat 72 jam.
    6. Override keputusan oleh DPO disertai alasan resmi.
    7. Proteksi hak akses non-DPO (RBAC 403 Forbidden).

---

# Dokumentasi Teknis: Migrasi Arsitektur Frontend ke Inertia.js + Vue 3
**Aplikasi:** SiGAP-PDP  
**Dokumen Acuan:** SRS Bab 2 Poin 3 (Bahasa Pemrograman dan Framework) & Poin 4 (Komunikasi Data)  
**Branch:** `feature/inertia-vue-migration`  

## 1. Latar Belakang & Keselarasan SRS
Sesuai dengan spesifikasi resmi pada **SRS Bab 2**:
- **Front-End**: Dikembangkan menggunakan **Vue.js 3** (Composition API `<script setup>`).
- **Komunikasi Data**: Dikelola menggunakan protokol **Inertia.js**, menghubungkan front-end Vue.js dan back-end Laravel tanpa memerlukan REST API terpisah, sehingga aplikasi berjalan sebagai Single Page Application (SPA) yang cepat, reaktif, dan tetap mempertahankan keamanan session Laravel.

## 2. Rincian dan Fungsi File yang Dibuat / Diubah
1. **`composer.json` & `package.json`**:
   - Memasang `inertiajs/inertia-laravel` (v3.5.1) pada backend PHP di container `app`.
   - Memasang `@inertiajs/vue3`, `vue` (v3.5), dan `@vitejs/plugin-vue` pada container `node`.
2. **`app/Http/Middleware/HandleInertiaRequests.php` & `bootstrap/app.php`**:
   - Mendaftarkan middleware Inertia ke grup `web`.
   - Berbagi data global session: user login berserta peran (`auth.user`) dan notifikasi flash (`flash.success`, `flash.error`).
3. **`resources/views/app.blade.php`**:
   - Shell HTML dasar yang memuat direktif `@inertiaHead`, `@inertia`, dan pemanggilan bundler Vite.
4. **`vite.config.js` & `resources/js/app.js`**:
   - Mengintegrasikan plugin Vue 3 dan path alias `@` ke direktori `resources/js`.
   - Menginisialisasi `createInertiaApp` dengan Vue 3 dan progress bar.
5. **`resources/js/Layouts/AppLayout.vue`**:
   - Base layout SPA terpadu: navbar atas dengan logo, status akun DPO/IT/Management, tombol logout, flash notification banner, dan slot konten utama.
6. **`resources/js/Pages/Auth/Login.vue`**:
   - Halaman login SPA dengan form reactivity `useForm`, proteksi lockout, dan demo account selector.
7. **`resources/js/Pages/Incidents/Index.vue`**:
   - Dasbor kepatuhan utama dengan 5 kartu metrik kepatuhan, tabel data insiden interaktif, badge status dot, dan navigasi paginasi.
8. **`resources/js/Pages/Incidents/Create.vue`**:
   - Formulir pelaporan insiden baru dengan validasi reaktif dan nomor tiket otomatis.
9. **`resources/js/Pages/Incidents/Show.vue`**:
   - Komponen detail insiden interaktif memuat linimasa kronologi, unggah berkas bukti tersanitasi PII otomatis, konfirmasi jumlah terdampak, checklist kategori data, kalkulasi skor bahaya, dan aksi persetujuan/override DPO.
10. **`app/Http/Controllers/AuthController.php` & `app/Http/Controllers/IncidentController.php`**:
    - Mengubah pengembalian tampilan menjadi `Inertia::render()`.
11. **Feature Test Suites (`AuthTest`, `IncidentTest`, `EvidenceTest`, `AssessmentTest`)**:
    - Mengadaptasi asersi pengujian menggunakan `$response->assertInertia(...)`. Seluruh 26 skenario pengujian lulus 100% (129 assertions).



