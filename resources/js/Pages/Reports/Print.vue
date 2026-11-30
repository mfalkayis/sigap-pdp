<script setup>
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
    draft: {
        type: Object,
        required: true,
    },
    htmlContent: {
        type: String,
        required: true,
    },
    dpo: {
        type: Object,
        required: true,
    },
    printedAt: {
        type: String,
        required: true,
    },
});

const triggerPrint = () => {
    window.print();
};

const formatReportType = (type) => {
    switch (type) {
        case 'PDPC_NOTIFICATION':
            return 'Laporan Notifikasi Resmi Otoritas PDP (Pasal 46 Ayat 1 & 2)';
        case 'DATA_SUBJECT_NOTIFICATION':
            return 'Pemberitahuan Tertulis Subjek Data Pribadi (Pasal 46 Ayat 1 Huruf b)';
        case 'EXECUTIVE_SUMMARY':
            return 'Ringkasan Eksekutif Dewan Direksi & Manajemen';
        default:
            return type;
    }
};
</script>

<template>
    <Head :title="`${incident.code} - Official Document (${draft.type})`" />

    <div class="print-container">
        <!-- Floating Action Bar (Hanya tampil di layar, disembunyikan saat cetak) -->
        <header class="action-bar no-print">
            <div class="action-left">
                <Link :href="route('incidents.show', incident.id)" class="btn-back">
                    ← Kembali ke Detail Insiden
                </Link>
                <div class="doc-meta-badge">
                    <span class="badge-code">{{ incident.code }}</span>
                    <span :class="['badge-status', draft.status === 'FINAL' ? 'status-final' : 'status-draft']">
                        {{ draft.status === 'FINAL' ? '✓ DOKUMEN FINAL' : '● DRAF REVISI' }}
                    </span>
                    <span class="badge-rev">Rev #{{ draft.versions?.[0]?.version_no || 1 }}</span>
                </div>
            </div>

            <div class="action-right">
                <span class="print-hint">💡 Pada dialog printer, pilih <strong>Destination: Save as PDF</strong></span>
                <button type="button" class="btn-print" @click="triggerPrint">
                    🖨️ Cetak / Simpan PDF
                </button>
            </div>
        </header>

        <!-- Kertas Lembar Dokumen Resmi (Format A4) -->
        <main class="page-sheet">
            <!-- Kop Surat Resmi Pengendali Data Pribadi -->
            <header class="doc-letterhead">
                <div class="letterhead-brand">
                    <div class="brand-emblem">PDP</div>
                    <div class="brand-text">
                        <h1 class="institution-name">SISTEM INFORMASI & OTOMATISASI LAPORAN INSIDEN PDP</h1>
                        <p class="institution-sub">UNIT KERJA DATA PROTECTION OFFICER (DPO) & TIM TANGGAP DARURAT SIBER</p>
                        <p class="institution-legal">Sesuai Ketentuan Undang-Undang Republik Indonesia Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi</p>
                    </div>
                </div>
                <div class="letterhead-divider"></div>
            </header>

            <!-- Metadata Dokumen & Nomor Berkas -->
            <section class="doc-reference-bar">
                <div class="ref-col">
                    <div class="ref-row">
                        <span class="ref-label">Nomor Surat :</span>
                        <span class="ref-value">SP-PDP/{{ incident.code }}/{{ draft.id }}/{{ new Date().getFullYear() }}</span>
                    </div>
                    <div class="ref-row">
                        <span class="ref-label">Sifat :</span>
                        <span class="ref-value text-red"><strong>RAHASIA (STRICTLY CONFIDENTIAL)</strong></span>
                    </div>
                    <div class="ref-row">
                        <span class="ref-label">Klasifikasi :</span>
                        <span class="ref-value">{{ formatReportType(draft.type) }}</span>
                    </div>
                </div>
                <div class="ref-col text-right">
                    <div class="ref-row">
                        <span class="ref-label">Tanggal Terbit :</span>
                        <span class="ref-value">{{ printedAt }}</span>
                    </div>
                    <div class="ref-row">
                        <span class="ref-label">Status Keabsahan :</span>
                        <span class="ref-value">
                            <strong :class="draft.status === 'FINAL' ? 'text-green' : 'text-amber'">
                                {{ draft.status === 'FINAL' ? 'TERVERIFIKASI RESMI' : 'DRAF SEMENTARA' }}
                            </strong>
                        </span>
                    </div>
                    <div class="ref-row">
                        <span class="ref-label">Sistem Pelapor :</span>
                        <span class="ref-value">SiGAP-PDP v1.0 (Audit Trail Verified)</span>
                    </div>
                </div>
            </section>

            <!-- Ringkasan Parameter Hukum Insiden -->
            <section class="executive-summary-box">
                <h2 class="box-title">RINGKASAN PARAMETER INSIDEN & STATUS KEPATUHAN</h2>
                <div class="box-grid">
                    <div class="grid-item">
                        <span class="item-label">ID / Kode Insiden</span>
                        <span class="item-value font-mono">{{ incident.code }}</span>
                    </div>
                    <div class="grid-item">
                        <span class="item-label">Waktu Deteksi Awal</span>
                        <span class="item-value font-mono">{{ incident.discovered_at || '-' }}</span>
                    </div>
                    <div class="grid-item">
                        <span class="item-label">Infrastruktur / Sistem</span>
                        <span class="item-value">{{ incident.affected_system || '-' }}</span>
                    </div>
                    <div class="grid-item">
                        <span class="item-label">Kewajiban Lapor (UU PDP)</span>
                        <span class="item-value font-bold text-red">
                            {{ incident.latest_assessment?.is_notifiable ? 'WAJIB LAPOR KE OTORITAS' : 'INTERNAL RECORD' }}
                        </span>
                    </div>
                    <div class="grid-item">
                        <span class="item-label">Estimasi Subjek Data Terdampak</span>
                        <span class="item-value font-bold">
                            {{ incident.latest_assessment?.confirmed_affected_count?.toLocaleString() || incident.estimated_affected_individuals || '0' }} Individu
                        </span>
                    </div>
                    <div class="grid-item">
                        <span class="item-label">Tingkat Risiko Kerugian</span>
                        <span class="item-value font-bold">
                            {{ incident.latest_assessment?.harm_category || 'Assessed' }} (Harm Score: {{ incident.latest_assessment?.calculated_harm_score || '0' }})
                        </span>
                    </div>
                </div>
            </section>

            <!-- Isi Utama Dokumen Hasil Konversi Markdown ke Semantic HTML -->
            <article class="report-content" v-html="htmlContent"></article>

            <!-- Blok Tanda Tangan & Pengesahan DPO (Human-in-the-Loop) -->
            <footer class="doc-signature-section">
                <div class="sign-meta">
                    <p class="sign-city">Jakarta / Lokasi Pengendali Data, {{ printedAt.split(',')[0] }}</p>
                    <p class="sign-role">Pejabat Pelindung Data Pribadi (Data Protection Officer)</p>
                    
                    <!-- Stempel Digital / Segel Verifikasi Dokumen -->
                    <div :class="['digital-stamp', draft.status === 'FINAL' ? 'stamp-final' : 'stamp-draft']">
                        <div class="stamp-inner">
                            <span class="stamp-icon">{{ draft.status === 'FINAL' ? '✓' : '!' }}</span>
                            <span class="stamp-org">SiGAP-PDP VERIFIED</span>
                            <span class="stamp-status">{{ draft.status === 'FINAL' ? 'DOKUMEN RESMI FINAL' : 'DRAF PENELITIAN' }}</span>
                            <span class="stamp-date">{{ printedAt }}</span>
                        </div>
                    </div>

                    <p class="sign-name"><strong><u>{{ dpo.name }}</u></strong></p>
                    <p class="sign-credential">NIP / Kredensial DPO: DPO-ID-{{ dpo.id }} | {{ dpo.email }}</p>
                </div>

                <div class="legal-disclaimer">
                    <p>
                        Dokumen ini digenerate dan diverifikasi secara resmi melalui sistem otomasi pelaporan insiden SiGAP-PDP
                        berdasarkan data telemetri, ekstraksi log forensik berbasis AI, serta penelaahan hukum oleh Pejabat Pelindung Data Pribadi.
                        Segala bentuk pemalsuan atau manipulasi dokumen ini tunduk pada ketentuan hukum pidana dan administratif yang berlaku.
                    </p>
                </div>
            </footer>
        </main>
    </div>
</template>

<style scoped>
/* Kontainer Layar Utama */
.print-container {
    background-color: #0F172A;
    min-height: 100vh;
    padding-bottom: 60px;
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #1E293B;
}

/* Floating Action Bar */
.action-bar {
    position: sticky;
    top: 0;
    z-index: 50;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 28px;
    background-color: #1E293B;
    border-bottom: 1px solid #334155;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}
.action-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.btn-back {
    color: #94A3B8;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: color 0.15s ease;
}
.btn-back:hover {
    color: #FFFFFF;
}
.doc-meta-badge {
    display: flex;
    align-items: center;
    gap: 8px;
}
.badge-code {
    background: #0F172A;
    color: #38BDF8;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-family: monospace;
    font-weight: 700;
    border: 1px solid #0284C7;
}
.badge-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.status-final {
    background: #064E3B;
    color: #34D399;
    border: 1px solid #059669;
}
.status-draft {
    background: #78350F;
    color: #FBBF24;
    border: 1px solid #D97706;
}
.badge-rev {
    background: #334155;
    color: #E2E8F0;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
}

.action-right {
    display: flex;
    align-items: center;
    gap: 16px;
}
.print-hint {
    color: #94A3B8;
    font-size: 12px;
}
.btn-print {
    background-color: #2563EB;
    color: #FFFFFF;
    border: none;
    padding: 8px 20px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.4);
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.btn-print:hover {
    background-color: #1D4ED8;
    transform: translateY(-1px);
}

/* Lembar Kertas Dokumen (A4 Proportion) */
.page-sheet {
    max-width: 210mm;
    margin: 32px auto;
    background-color: #FFFFFF;
    padding: 22mm 20mm;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
    border-radius: 4px;
    box-sizing: border-box;
    line-height: 1.6;
}

/* Kop Surat */
.doc-letterhead {
    margin-bottom: 20px;
}
.letterhead-brand {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 14px;
}
.brand-emblem {
    width: 62px;
    height: 62px;
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    color: #FFFFFF;
    font-size: 22px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    letter-spacing: 1px;
    border: 2px solid #DBEAFE;
}
.brand-text {
    flex: 1;
}
.institution-name {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}
.institution-sub {
    margin: 2px 0 0 0;
    font-size: 12px;
    font-weight: 700;
    color: #2563EB;
}
.institution-legal {
    margin: 2px 0 0 0;
    font-size: 10px;
    color: #64748B;
}
.letterhead-divider {
    border-top: 3px solid #0F172A;
    border-bottom: 1px solid #0F172A;
    height: 3px;
    margin-top: 10px;
}

/* Metadata Baris Referensi Surat */
.doc-reference-bar {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    margin-bottom: 22px;
    padding-bottom: 12px;
    border-bottom: 1px dashed #CBD5E1;
}
.ref-row {
    margin-bottom: 4px;
}
.ref-label {
    color: #64748B;
    display: inline-block;
    width: 110px;
}
.ref-value {
    color: #0F172A;
}
.text-right {
    text-align: right;
}
.text-red {
    color: #DC2626;
}
.text-green {
    color: #059669;
}
.text-amber {
    color: #D97706;
}
.font-mono {
    font-family: monospace;
}
.font-bold {
    font-weight: 700;
}

/* Kotak Parameter Eksekutif */
.executive-summary-box {
    background-color: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-left: 4px solid #2563EB;
    padding: 12px 16px;
    margin-bottom: 24px;
    border-radius: 4px;
}
.box-title {
    margin: 0 0 10px 0;
    font-size: 11px;
    font-weight: 800;
    color: #1E293B;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.box-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px 16px;
}
.grid-item {
    font-size: 11px;
    display: flex;
    flex-direction: column;
}
.item-label {
    color: #64748B;
    font-size: 10px;
    margin-bottom: 1px;
}
.item-value {
    color: #0F172A;
}

/* Tipografi Isi Dokumen (Hasil Parse Markdown) */
.report-content :deep(h1) {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
    border-bottom: 1px solid #E2E8F0;
    padding-bottom: 8px;
    margin-top: 24px;
    margin-bottom: 12px;
    text-transform: uppercase;
}
.report-content :deep(h2) {
    font-size: 14px;
    font-weight: 800;
    color: #1E293B;
    margin-top: 20px;
    margin-bottom: 8px;
    text-transform: uppercase;
    border-left: 3px solid #3B82F6;
    padding-left: 8px;
}
.report-content :deep(h3) {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin-top: 14px;
    margin-bottom: 6px;
}
.report-content :deep(p) {
    font-size: 12px;
    color: #334155;
    line-height: 1.6;
    margin-top: 0;
    margin-bottom: 10px;
}
.report-content :deep(ul),
.report-content :deep(ol) {
    font-size: 12px;
    color: #334155;
    margin-top: 0;
    margin-bottom: 12px;
    padding-left: 20px;
    line-height: 1.6;
}
.report-content :deep(li) {
    margin-bottom: 4px;
}
.report-content :deep(strong) {
    color: #0F172A;
    font-weight: 700;
}
.report-content :deep(hr) {
    border: 0;
    border-top: 1px dashed #CBD5E1;
    margin: 18px 0;
}

/* Kolom Tanda Tangan & Pengesahan */
.doc-signature-section {
    margin-top: 36px;
    padding-top: 18px;
    border-top: 1px solid #E2E8F0;
    page-break-inside: avoid;
}
.sign-meta {
    margin-left: auto;
    width: 280px;
    text-align: center;
}
.sign-city {
    font-size: 11px;
    color: #64748B;
    margin-bottom: 4px;
}
.sign-role {
    font-size: 11px;
    font-weight: 700;
    color: #0F172A;
    margin-bottom: 12px;
}
.digital-stamp {
    width: 180px;
    height: 80px;
    margin: 8px auto 14px auto;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px dashed;
    text-align: center;
    transform: rotate(-2deg);
}
.stamp-final {
    border-color: #059669;
    background-color: #ECFDF5;
    color: #065F46;
}
.stamp-draft {
    border-color: #D97706;
    background-color: #FFFBEB;
    color: #92400E;
}
.stamp-inner {
    display: flex;
    flex-direction: column;
    align-items: center;
}
.stamp-icon {
    font-size: 16px;
    font-weight: 900;
}
.stamp-org {
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.5px;
}
.stamp-status {
    font-size: 10px;
    font-weight: 800;
}
.stamp-date {
    font-size: 7px;
    opacity: 0.8;
}
.sign-name {
    margin: 0;
    font-size: 13px;
    color: #0F172A;
}
.sign-credential {
    margin: 2px 0 0 0;
    font-size: 9px;
    color: #64748B;
    font-family: monospace;
}
.legal-disclaimer {
    margin-top: 24px;
    padding-top: 8px;
    border-top: 1px solid #F1F5F9;
    font-size: 8px;
    color: #94A3B8;
    text-align: justify;
    line-height: 1.4;
}

/* ==========================================================================
   CSS KHUSUS PENCETAKAN / PRINT MEDIA (A4 FORMAT)
   ========================================================================== */
@media print {
    /* Hilangkan semua elemen browser dan toolbar navigasi */
    .no-print {
        display: none !important;
    }

    body, .print-container {
        background-color: #FFFFFF !important;
        padding: 0 !important;
        margin: 0 !important;
        color: #000000 !important;
    }

    .page-sheet {
        box-shadow: none !important;
        border-radius: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
    }

    /* Pastikan warna latar belakang dan garis tercetak */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Hindari potongan halaman di tengah komponen penting */
    .doc-letterhead,
    .doc-reference-bar,
    .executive-summary-box,
    .doc-signature-section {
        page-break-inside: avoid !important;
    }

    @page {
        size: A4 portrait;
        margin: 15mm 15mm 15mm 15mm;
    }
}
</style>
