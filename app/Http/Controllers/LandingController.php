<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LandingController extends Controller
{
    /**
     * Menampilkan halaman utama produk (Public SaaS Landing Page), perbandingan paket, & FAQ (SRS 2.6, UC-27, RF-37).
     */
    public function welcome(): InertiaResponse
    {
        return Inertia::render('Welcome', [
            'plans' => $this->planDefinitions(),
        ]);
    }

    /**
     * Menampilkan halaman panduan kepatuhan, peran AI, & FAQ di dalam aplikasi bagi pengguna terautentikasi (UC-27 & RF-37).
     */
    public function faq(): InertiaResponse
    {
        return Inertia::render('Faq/Index', [
            'plans' => $this->planDefinitions(),
            'appVersion' => config('app.version', '1.0.0'),
        ]);
    }

    /**
     * Definisi kuota & harga resmi Paket Free vs Premium (SRS Bab 2.6).
     */
    protected function planDefinitions(): array
    {
        return [
            'free' => [
                'code' => 'FREE',
                'name' => 'Free',
                'price_idr' => 0,
                'price_display' => 'IDR 0',
                'period' => 'forever',
                'summary' => 'Core forensic ingestion, statutory assessment, and regulator reporting for small compliance teams.',
                'max_active_incidents' => 3,
                'max_active_users' => 3,
                'included' => [
                    'Up to 3 active breach investigations',
                    'Up to 3 active user accounts across DPO, IT Staff, and Management',
                    'Automated PII masking before external AI log extraction',
                    'Rule-based + AI notifiability & significant harm assessment',
                    'Official PDPC regulatory draft, version history, and A4 PDF export',
                    '72-hour statutory countdown alerts and immutable audit trail',
                ],
                'locked' => [
                    'AI-drafted individual data subject notification (manual template included)',
                    'AI-drafted executive summary for Management',
                ],
            ],
            'premium' => [
                'code' => 'PREMIUM',
                'name' => 'Premium',
                'price_idr' => 199000,
                'price_display' => 'IDR 199,000',
                'intl_note' => 'Approx. SGD 17 / USD 12.50 per 30 days',
                'period' => 'per 30 days',
                'summary' => 'Unlimited incident capacity and full AI drafting suite for multi-system compliance teams.',
                'max_active_incidents' => null,
                'max_active_users' => null,
                'included' => [
                    'Unlimited active breach investigations',
                    'Unlimited active user accounts with granular incident assignment',
                    'Everything in Free: PII masking, 72-hour alerts, PDF export, and audit logs',
                    'Unlocked: AI-generated individual notification drafts',
                    'Unlocked: AI-generated executive summaries for Management',
                    '30-day non-recurring pass via Midtrans with zero data loss on expiry',
                ],
                'locked' => [],
            ],
        ];
    }
}
