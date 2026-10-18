# SiGAP-PDP — Aplikasi Web Berbasis AI untuk Pelaporan Insiden Data Pribadi

Platform web yang mengotomatisasi penyusunan laporan insiden kebocoran data pribadi sesuai ketentuan **Personal Data Protection Act (PDPA) Singapura**.

## 🛠️ Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 11 (PHP 8.2) |
| Frontend | Vue.js 3 + Inertia.js |
| CSS | Tailwind CSS 3 |
| Database | MySQL 8.0 |
| AI | LLM via REST API |
| Payment | Midtrans (Sandbox) |
| DevEnv | Docker + Docker Compose |

## 🚀 Cara Menjalankan (Development)

### Prasyarat
- Docker Desktop (running)
- Git

### Setup Pertama Kali

```bash
# 1. Clone repository
git clone https://github.com/mfalkayis/sigap-pdp.git
cd sigap-pdp

# 2. Copy file environment
cp .env.example .env

# 3. Build dan jalankan container
docker compose up -d --build

# 4. Install dependencies PHP
docker compose exec app composer install

# 5. Generate app key
docker compose exec app php artisan key:generate

# 6. Jalankan migration
docker compose exec app php artisan migrate --seed
```

### Akses Aplikasi

| Service | URL |
|---------|-----|
| Web App | http://localhost:8000 |
| Vite HMR | http://localhost:5173 |
| MySQL | localhost:3306 |

### Perintah Umum

```bash
# Jalankan semua container
docker compose up -d

# Hentikan semua container
docker compose down

# Masuk ke container PHP
docker compose exec app bash

# Jalankan artisan command
docker compose exec app php artisan <command>

# Lihat log
docker compose logs -f
```

## 🌿 Git Branching Strategy

```
main      ← Production-ready
develop   ← Integration branch
feature/* ← Feature branches
```

## 👤 Author

Muhammad Farel Alkayis (11241053)
