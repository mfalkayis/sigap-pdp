<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SiGAP-PDP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        body {
            background-color: #0B0F19;
            color: #E2E8F0;
            min-height: 100vh;
            padding: 32px 24px;
        }
        .container {
            max-width: 960px;
            margin: 0 auto;
        }
        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #111827;
            border: 1px solid #1F2937;
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 32px;
        }
        .nav-brand {
            font-size: 18px;
            font-weight: 800;
            color: #F8FAFC;
        }
        .user-meta {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .role-badge {
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-dpo {
            background: rgba(168, 85, 247, 0.15);
            color: #C084FC;
            border: 1px solid rgba(168, 85, 247, 0.3);
        }
        .role-it {
            background: rgba(59, 130, 246, 0.15);
            color: #60A5FA;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        .role-mgmt {
            background: rgba(16, 185, 129, 0.15);
            color: #34D399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .btn-logout {
            background: #1E293B;
            border: 1px solid #334155;
            color: #EF4444;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.1);
            border-color: #EF4444;
        }
        .card {
            background: #111827;
            border: 1px solid #1F2937;
            border-radius: 14px;
            padding: 28px;
            margin-bottom: 24px;
        }
        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #F8FAFC;
            margin-bottom: 8px;
        }
        .card-desc {
            font-size: 14px;
            color: #94A3B8;
            line-height: 1.6;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        .feature-box {
            background: #1E293B;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 20px;
        }
        .feature-box h4 {
            font-size: 14px;
            font-weight: 700;
            color: #F1F5F9;
            margin-bottom: 6px;
        }
        .feature-box p {
            font-size: 12px;
            color: #94A3B8;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="navbar">
            <div class="nav-brand">🛡️ SiGAP-PDP</div>
            <div class="user-meta">
                <div>
                    <span style="font-weight: 600; font-size: 14px;">{{ auth()->user()->name }}</span>
                    @if (auth()->user()->isDpo())
                        <span class="role-badge role-dpo">DPO</span>
                    @elseif (auth()->user()->isItStaff())
                        <span class="role-badge role-it">IT Staff</span>
                    @else
                        <span class="role-badge role-mgmt">Management</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn-logout">Keluar</button>
                </form>
            </div>
        </header>

        <main>
            <div class="card">
                <h2 class="card-title">Selamat Datang, {{ auth()->user()->name }}!</h2>
                <p class="card-desc">
                    Autentikasi & RBAC (Role-Based Access Control) telah aktif. Anda terdaftar dengan hak akses 
                    <strong>{{ auth()->user()->role->label() }}</strong> sesuai dengan dokumen desain arsitektur SDD.
                </p>

                <div class="features-grid">
                    @if (auth()->user()->isDpo())
                        <div class="feature-box">
                            <h4>📋 Manajemen Insiden & Keputusan</h4>
                            <p>DPO berwenang menjalankan assessment, override rekomendasi AI, dan memfinalisasi laporan notifikasi PDPC.</p>
                        </div>
                        <div class="feature-box">
                            <h4>👥 Manajemen Pengguna</h4>
                            <p>Mengelola akun tim internal dan menugaskan staf teknis untuk penanganan insiden.</p>
                        </div>
                        <div class="feature-box">
                            <h4>💳 Paket Layanan & Kuota</h4>
                            <p>Mengelola langganan Free/Premium dan melihat riwayat transaksi Midtrans.</p>
                        </div>
                    @elseif (auth()->user()->isItStaff())
                        <div class="feature-box">
                            <h4>🔍 Pencatatan Bukti (Evidence)</h4>
                            <p>Mengunggah file log teknis dan catatan insiden untuk diekstraksi timeline oleh AI.</p>
                        </div>
                        <div class="feature-box">
                            <h4>⏱️ Verifikasi Timeline</h4>
                            <p>Memverifikasi urutan kronologi kejadian kebocoran data yang ditugaskan kepada Anda.</p>
                        </div>
                    @else
                        <div class="feature-box">
                            <h4>📊 Ringkasan Eksekutif</h4>
                            <p>Meninjau ringkasan dampak risiko dan status kepatuhan hukum insiden perusahaan.</p>
                        </div>
                    @endif
                </div>
            </div>
        </main>
    </div>
</body>
</html>
