# Panduan Deploy SiGAP-PDP ke VPS Ubuntu (Docker Compose + Auto-HTTPS)

Panduan langkah demi langkah untuk men-deploy **SiGAP-PDP** dari nol hingga online dengan HTTPS (Let's Encrypt otomatis via Caddy), MySQL 8 terisolasi, Queue, dan Scheduler 24/7.

---

## Langkah 1: Siapkan VPS & Domain

### A. Jalur Gratis Mahasiswa (GitHub Student Developer Pack)
1. Daftar di https://education.github.com/pack menggunakan email kampus (`11241053@student...`).
2. Klaim salah satu kredit cloud:
   - **DigitalOcean** (kredit gratis \$200) → buat 1 Droplet **Ubuntu 24.04 LTS**, region **Singapore (SGP1)**, paket **2 GB RAM / 1 vCPU** (\$12/bulan).
   - Atau **Azure for Students** (kredit gratis \$100) → buat VM **Ubuntu 24.04 LTS** (Standard B1ms / B2s, Southeast Asia).
3. Klaim domain gratis `.me` di **Namecheap** (via Student Pack) atau beli domain `.my.id` (~Rp 15.000–Rp 25.000/tahun) di DomaiNesia / Niagahoster / Rumahweb.

### B. Jalur VPS Lokal Indonesia (Alternatif)
- Sewa VPS **Ubuntu 24.04 LTS** minimal **2 GB RAM / 2 vCPU** (IDCloudHost, Biznet Gio, Nevacloud, dll.) + domain `.my.id`.

---

## Langkah 2: Arahkan Domain (DNS) ke IP VPS

Masuk ke panel DNS domain kamu (Namecheap / Cloudflare / DomaiNesia) dan tambahkan **A Record**:

| Type | Host / Name | Value / Target | TTL |
| :--- | :--- | :--- | :--- |
| `A` | `@` | `<IP_PUBLIK_VPS_KAMU>` | Auto / 300 |
| `A` | `www` | `<IP_PUBLIK_VPS_KAMU>` | Auto / 300 |

Tunggu 2–10 menit sampai propagasi DNS aktif (cek dengan `ping domain-kamu.my.id`).

---

## Langkah 3: Setup Awal VPS (SSH, Firewall, Swap, & Docker)

Masuk ke VPS lewat terminal PowerShell di laptop:
```bash
ssh root@<IP_PUBLIK_VPS_KAMU>
```

Jalankan perintah setup awal ini satu per satu di dalam VPS:

```bash
# 1. Update paket Ubuntu
apt update && apt upgrade -y

# 2. Aktifkan UFW Firewall (hanya buka SSH 22, HTTP 80, HTTPS 443)
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw --force enable
ufw status

# 3. Tambahkan Swap 2GB (melindungi RAM saat build Docker di VPS 2GB)
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab

# 4. Install Docker Engine & Docker Compose Plugin resmi
curl -fsSL https://get.docker.com | sh
docker --version
docker compose version
```

---

## Langkah 4: Clone Repo & Konfigurasi `.env` Produksi

```bash
mkdir -p /var/www
cd /var/www
git clone https://github.com/<USERNAME_GITHUB_KAMU>/sigap-pdp.git
cd sigap-pdp
cp .env.example .env
nano .env
```

Isi `.env` produksi di VPS dengan nilai berikut (ganti yang bertanda `<>`):

```env
APP_NAME="SiGAP-PDP"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
DOMAIN=domain-kamu.my.id
APP_URL=https://domain-kamu.my.id

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=sigap_pdp
DB_USERNAME=sigap_user
DB_PASSWORD=<BUAT_PASSWORD_ACAK_KUAT_20_KARAKTER>
DB_ROOT_PASSWORD=<BUAT_ROOT_PASSWORD_ACAK_KUAT_20_KARAKTER>

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=<EMAIL_GMAIL_KAMU>
MAIL_PASSWORD=<16_KARAKTER_GMAIL_APP_PASSWORD>
MAIL_FROM_ADDRESS="<EMAIL_GMAIL_KAMU>"
MAIL_FROM_NAME="SiGAP-PDP"

GOOGLE_CLIENT_ID=<GOOGLE_CLIENT_ID_KAMU>
GOOGLE_CLIENT_SECRET=<GOOGLE_CLIENT_SECRET_KAMU>
GOOGLE_REDIRECT_URI="https://domain-kamu.my.id/auth/google/callback"

MIDTRANS_MODE=sandbox
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_CLIENT_KEY=<SB-Mid-client-KAMU>
MIDTRANS_SERVER_KEY=<SB-Mid-server-KAMU>

AI_PROVIDER=gemini
GEMINI_API_KEY=<GEMINI_API_KEY_KAMU>
```

Simpan file (`Ctrl+O` → `Enter` → `Ctrl+X`).

---

## Langkah 5: Deploy Pertama Kali (Auto-HTTPS Aktif!)

```bash
# 1. Build & jalankan 6 container produksi (Caddy, Nginx, App, MySQL, Queue, Scheduler)
docker compose -f docker-compose.prod.yml up -d --build

# 2. Generate APP_KEY produksi (hanya saat deploy pertama)
docker compose -f docker-compose.prod.yml exec app php artisan key:generate --force

# 3. Jalankan migrasi & (opsional) akun demo seeder
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force
# Opsional untuk akun demo:
# docker compose -f docker-compose.prod.yml exec app php artisan db:seed --force

# 4. Cache konfigurasi, route, & view agar super cepat
docker compose -f docker-compose.prod.yml exec app php artisan optimize

# 5. Pastikan seluruh 6 container berstatus Up
docker compose -f docker-compose.prod.yml ps
```

Buka `https://domain-kamu.my.id` di browser — Caddy otomatis menerbitkan SSL HTTPS Let's Encrypt dalam beberapa detik!

---

## Langkah 6: Update URL Publik di Google & Midtrans

1. **Google Cloud Console** → **APIs & Services → Credentials → OAuth Client ID**:
   - Tambahkan **Authorized JavaScript origins**: `https://domain-kamu.my.id`
   - Tambahkan **Authorized redirect URIs**: `https://domain-kamu.my.id/auth/google/callback`
2. **Midtrans Sandbox Dashboard** → **Settings → Configuration**:
   - Isi **Payment Notification URL**: `https://domain-kamu.my.id/webhooks/midtrans`
   - Isi **Finish Redirect URL**: `https://domain-kamu.my.id/billing`

---

## Langkah 7: Pasang Backup Database Harian Otomatis & Update Kode

### Backup Harian (Crontab jam 02:00 dini hari, retensi 7 hari)
```bash
chmod +x /var/www/sigap-pdp/deploy/deploy.sh /var/www/sigap-pdp/deploy/backup-db.sh
(crontab -l 2>/dev/null; echo "0 2 * * * /var/www/sigap-pdp/deploy/backup-db.sh >> /var/log/sigap-backup.log 2>&1") | crontab -
```

### Setiap Kali Ada Update Kode Baru di GitHub (`main`)
Cukup SSH ke VPS dan jalankan 1 perintah:
```bash
cd /var/www/sigap-pdp && bash deploy/deploy.sh
```
