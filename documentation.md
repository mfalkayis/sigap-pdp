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

## 5. Ringkasan Kesimpulan
Perubahan di 11 file ini membentuk satu kesatuan ekosistem **Autentikasi & RBAC** yang utuh dari database, model, middleware, controller, hingga tampilan. 
Semua rancangan ini bersumber langsung dari dokumen **SRS** dan **SDD** yang sudah kamu susun sebelumnya.
