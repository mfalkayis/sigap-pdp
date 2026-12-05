# SiGAP-PDP — Panduan Cepat & Command Line Harian

## 1. Versi Online (Azure VPS — Selalu Hidup 24/7)

- **URL Aplikasi**: `https://sigap-pdp.indonesiacentral.cloudapp.azure.com`
- **Catatan Penting**: Kamu **TIDAK perlu menyalakan apa pun di laptop** agar versi online ini jalan. Seluruh 6 container produksi (`caddy`, `nginx`, `app`, `mysql`, `queue`, `scheduler`) berjalan otomatis 24/7 di server Azure Indonesia Central (`restart: unless-stopped`).

### Masuk ke VPS (jika perlu cek log / update kode)
```powershell
ssh sigapadmin@70.153.143.162
```

### Update Aplikasi di VPS (setelah push rilis baru ke `main`)
```bash
cd /var/www/sigap-pdp
bash deploy/deploy.sh
```

### Cek Status / Log Container di VPS
```bash
cd /var/www/sigap-pdp
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml exec app tail -n 50 storage/logs/laravel.log
```

### Jika Mengubah `.env` di VPS
```bash
cd /var/www/sigap-pdp
docker compose -f docker-compose.prod.yml up -d --force-recreate app queue scheduler
docker compose -f docker-compose.prod.yml exec app php artisan optimize
```

---

## 2. Versi Lokal di Laptop (`http://localhost:8000`)

Gunakan langkah ini setiap kali kamu **baru menyalakan laptop** dan ingin menjalankan / mengembangkan SiGAP-PDP secara lokal:

### Langkah 1: Buka Docker Desktop
Buka aplikasi **Docker Desktop** di Windows dan tunggu ~15–30 detik sampai status di pojok kiri bawah berwarna hijau (**Engine running**).

### Langkah 2: Nyalakan Semua Container Proyek
Buka **PowerShell** di folder proyek (`c:\Users\asus\Documents\Farel\Semester 5\IPPL\sigap-pdp`) lalu jalankan:
```powershell
docker compose up -d app nginx mysql queue scheduler
```
Buka browser ke: **`http://localhost:8000`**

### Langkah 3: Jika Baru Mengubah File Vue / CSS (Build Aset Frontend)
```powershell
docker compose run --rm node node ./node_modules/vite/bin/vite.js build
```

### Langkah 4: Jalankan Seluruh Pengujian Otomatis (PHPUnit)
```powershell
docker compose exec -T app php artisan test
```

### Langkah 5: Matikan Container Lokal (Saat Selesai / Hemat RAM)
```powershell
docker compose stop
```
*(Gunakan `docker compose stop`, **jangan** pakai `docker compose down -v` karena flag `-v` akan menghapus data MySQL lokal).*

---

## 3. Perintah GitFlow & Rilis Versi (Setiap Ada Perubahan)

```powershell
# 1. Pastikan selalu mulai dari develop (JANGAN edit langsung di main!)
git checkout develop
git checkout -b feature/nama-fitur-baru

# 2. Setelah selesai coding & test lolos
git add -A
git commit -m "feat: deskripsi singkat perubahan"

# 3. Gabungkan ke develop dan push
git checkout develop
git merge --no-ff feature/nama-fitur-baru
git push origin develop

# 4. Saat siap rilis versi baru ke main (misal v1.1.0)
#    Update version di config/app.php & CHANGELOG.md lewat branch release/v1.1.0
git checkout -b release/v1.1.0
git add config/app.php CHANGELOG.md
git commit -m "chore(release): bump version to 1.1.0"
git checkout main
git merge --no-ff release/v1.1.0 -m "release: v1.1.0"
git tag -a v1.1.0 -m "Release v1.1.0"
git checkout develop
git merge --no-ff release/v1.1.0
git push origin main develop --tags
```
