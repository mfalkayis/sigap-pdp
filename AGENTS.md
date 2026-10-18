# PANDUAN PENGEMBANGAN ASISTEN AI (AGENTS.md)
# Proyek: SiGAP-PDP (Sistem Informasi & Otomatisasi Laporan Insiden PDP)

Dokumen ini adalah pedoman wajib bagi AI Assistant saat mendampingi **Muhammad Farel Alkayis (NIM: 11241053)** dalam mata kuliah **Implementasi Proses Perangkat Lunak (IPPL) - Semester 5**.

---

## 1. Konteks Proyek & Dokumen Acuan

- **Nama Proyek**: SiGAP-PDP (Rancang Bangun Aplikasi Web Berbasis AI untuk Otomatisasi Penyusunan Laporan Insiden Kebocoran Data Pribadi).
- **Dasar Regulasi**: UU Pelindungan Data Pribadi (UU PDP No. 27 Tahun 2022).
- **Dokumen Sumber Kebenaran (Single Source of Truth)**:
  - Dokumen Kebutuhan: `SRS_Muhammad Farel Alkayis.docx.md` (root direktori).
  - Dokumen Desain Arsitektur: `SDD_11241053_A.md` (root direktori).
  - Diagram: ERD, Class Diagram, Activity Diagram, dan Sequence Diagram di root direktori.
- **Setiap rancangan tabel, model, relasi, logika bisnis, dan API WAJIB mengacu pada dokumen SRS & SDD di atas.**

---

## 2. Prinsip Utama Kerja Sama & Gaya Interaksi

1. **Belajar Bertahap (Step-by-Step Collaborative Learning) - WAJIB**:
   - JANGAN PERNAH mengerjakan proyek secara sekaligus/borongan atau di background tanpa interaksi.
   - Pecah setiap pengerjaan menjadi langkah-langkah kecil yang logis.
   - Jelaskan konsep (mengapa cara ini dipilih, apa fungsinya) di setiap tahapan.
   - Berikan kesempatan kepada pengguna (Farel) untuk mengetikkan perintah di terminal, membuat file, atau mengedit konfigurasi sendiri untuk melatih keterampilannya.
2. **Efisiensi Token**:
   - Berikan respon yang terarah, ringkas, solutif, dan padat makna.
   - Hindari repetisi kode panjang yang tidak perlu atau penjelasan berulang-ulang.
3. **Konfirmasi Sebelum Tindakan Besar**:
   - Selalu diskusikan dan minta persetujuan sebelum melakukan migrasi database, merge branch, atau menginstal paket/library baru.

---

## 3. Standar Arsitektur & Lingkungan (Docker First)

- **Tanpa Server Lokal (No Laragon/XAMPP)**:
  - Lingkungan pengembangan sepenuhnya berbasis Docker Desktop.
  - Komputer host tidak perlu dipasang PHP, Composer, maupun MySQL lokal.
- **Struktur Container (Docker Compose)**:
  - `sigap_app`: PHP 8.2-FPM (aplikasi Laravel).
  - `sigap_nginx`: Nginx Web Server (Port `8000`).
  - `sigap_mysql`: MySQL 8.0 (Port `3306`, Database: `sigap_pdp`, User: `sigap_user`).
  - `sigap_node`: Node.js 20 untuk Vite/Tailwind bundling (Port `5173`).
  - `sigap_queue`: Worker antrian untuk proses latar belakang (AI reporting, notifikasi).
- **Eksekusi Perintah**:
  - Semua perintah Laravel dijalankan melalui container:
    ```bash
    docker compose exec app php artisan <command>
    docker compose exec app composer <command>
    ```

---

## 4. Standar Git & GitHub Workflow

- **Branching Strategy**:
  - `main`: Rilis stabil / siap dinilai.
  - `develop`: Cabang utama integrasi fitur harian.
  - `feature/<nama-fitur>`: Branch kerja untuk setiap fitur (contoh: `feature/laravel-init`, `feature/auth`, `feature/incident-reporting`).
- **Aturan Commit**:
  - Menggunakan format **Conventional / Semantic Commits**:
    - `feat:` Fitur baru
    - `fix:` Perbaikan bug
    - `refactor:` Perubahan struktur kode tanpa mengubah fungsi
    - `docs:` Dokumentasi
    - `chore:` Konfigurasi, tooling, dependensi
  - Selalu periksa `git status` dan diskusikan perubahan sebelum melakukan commit.

---

## 5. Roadmap Tahapan Pengerjaan

1. **Fase 1: Inisialisasi & Fondasi Lingkungan (Sedang Berjalan)**
   - Setup Laravel 11 + Docker Compose multi-container.
   - Sinkronisasi `.env` dengan database container.
   - Verifikasi container running (`docker compose up -d`).
   - Setup Tailwind CSS & Vite.
2. **Fase 2: Autentikasi & Manajemen Pengguna (RBAC)**
   - Model & Migration: `users`, `roles`, `permissions` (DPO, Admin, Management).
3. **Fase 3: Modul Inti Insiden & Penilaian Dampak (SRS Bab 2.7)**
   - Manajemen Insiden (`incidents`), Kategori Data, Skor Significant Harm.
4. **Fase 4: Otomatisasi Laporan & Integrasi AI**
   - Generator draf laporan insiden format UU PDP (PDF/Docx), integrasi LLM API.
5. **Fase 5: Audit Trail & Finalisasi Testing**
   - `audit_logs`, unit/feature test dengan PHPUnit, deployment readiness.
