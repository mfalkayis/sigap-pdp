<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\IncidentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;

// Public SaaS Landing Page, Paket Harga, & FAQ (SRS 2.6, UC-27, RF-37)
Route::get('/', [LandingController::class, 'welcome'])->name('home');

// Endpoint Publik Webhook Midtrans (UC-24 - Diverifikasi via SHA-512 Signature)
Route::post('/webhooks/midtrans', [BillingController::class, 'webhook'])->name('webhooks.midtrans');

// Autentikasi & Registrasi Pengguna
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.post');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

// Link Verifikasi Email Sekali Klik (Signed URL)
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmailLink'])
    ->middleware(['signed', 'throttle:6,1'])
    ->whereNumber('id')
    ->name('verification.verify.link');

// Area Autentikasi Dasar (Logout & Verifikasi Email)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::post('/email/verify/code', [AuthController::class, 'verifyEmailCode'])
        ->middleware('throttle:6,1')
        ->name('verification.verify.code');
    Route::post('/email/verify/resend', [AuthController::class, 'resendVerificationEmail'])
        ->middleware('throttle:3,1')
        ->name('verification.resend');
});

// Area Terproteksi (Login & Email Terverifikasi Diperlukan)
Route::middleware(['auth', 'verified.email'])->group(function () {
    // Dashboard Utama & Daftar Insiden (UC-13)
    Route::get('/dashboard', [IncidentController::class, 'index'])->name('dashboard');
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');

    // Pelaporan Insiden, Ubah Detail, Timeline Manual, & Unggah Bukti (UC-03, UC-04, UC-17, UC-18) - Khusus DPO & IT Staff
    Route::middleware('role:DPO,IT_STAFF')->group(function () {
        Route::get('/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
        Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
        Route::put('/incidents/{id}', [IncidentController::class, 'update'])->whereNumber('id')->name('incidents.update');
        Route::post('/incidents/{id}/evidence', [EvidenceController::class, 'store'])->whereNumber('id')->name('incidents.evidence.store');
        Route::delete('/incidents/{id}/evidence/{evidenceId}', [EvidenceController::class, 'destroy'])->whereNumber(['id', 'evidenceId'])->name('incidents.evidence.destroy');
        Route::post('/incidents/{id}/timeline', [IncidentController::class, 'storeTimeline'])->whereNumber('id')->name('incidents.timeline.store');
        Route::put('/incidents/{id}/timeline/{timelineId}', [IncidentController::class, 'updateTimeline'])->whereNumber(['id', 'timelineId'])->name('incidents.timeline.update');
    });

    // Notifikasi Peringatan In-App (UC-19 & UC-26)
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id')->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Modul Asesmen Kepatuhan & Keputusan Regulasi (UC-06, UC-07, UC-17) - Khusus DPO
    Route::middleware('role:DPO')->group(function () {
        Route::post('/incidents/{id}/confirm-affected', [AssessmentController::class, 'confirmAffected'])->whereNumber('id')->name('incidents.confirm-affected');
        Route::post('/incidents/{id}/assessments', [AssessmentController::class, 'runAssessment'])->whereNumber('id')->name('incidents.assessments.store');
        Route::post('/incidents/{id}/assessments/{assessmentId}/decide', [AssessmentController::class, 'decide'])->whereNumber(['id', 'assessmentId'])->name('incidents.assessments.decide');
        // Modul Pelaporan Regulasi & Penutupan Insiden (UC-07 s.d UC-12, UC-20, UC-21)
        Route::post('/incidents/{id}/reports', [ReportController::class, 'generate'])->whereNumber('id')->name('incidents.reports.generate');
        Route::put('/incidents/{id}/reports/{draftId}', [ReportController::class, 'update'])->whereNumber(['id', 'draftId'])->name('incidents.reports.update');
        Route::post('/incidents/{id}/reports/{draftId}/finalize', [ReportController::class, 'finalize'])->whereNumber(['id', 'draftId'])->name('incidents.reports.finalize');
        Route::get('/incidents/{id}/reports/{draftId}/export', [ReportController::class, 'export'])->whereNumber(['id', 'draftId'])->name('incidents.reports.export');
        Route::get('/incidents/{id}/reports/{draftId}/print', [ReportController::class, 'printView'])->whereNumber(['id', 'draftId'])->name('incidents.reports.print');
        Route::post('/incidents/{id}/submissions', [ReportController::class, 'recordSubmission'])->whereNumber('id')->name('incidents.submissions.store');
        // Manajemen Akun Pengguna (UC-15) - Khusus DPO
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword'])->whereNumber('id')->name('users.reset-password');
        Route::post('/users/{id}/toggle-active', [UserController::class, 'toggleActive'])->whereNumber('id')->name('users.toggle-active');
         // Jejak Audit Sistem Append-Only (RF-21 & SDD 3.5.10) - Khusus DPO
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        // Modul Langganan Paket Free/Premium & Pembayaran Midtrans (UC-22, UC-23, UC-25) - Khusus DPO
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/transactions/{id}/check-status', [BillingController::class, 'checkStatus'])->whereNumber('id')->name('billing.transactions.check');
        Route::post('/billing/transactions/{id}/cancel', [BillingController::class, 'cancel'])->whereNumber('id')->name('billing.transactions.cancel');
        Route::post('/billing/transactions/{id}/simulate', [BillingController::class, 'simulateSnapResult'])->whereNumber('id')->name('billing.transactions.simulate');
        // Verifikasi Entri Linimasa Temuan AI oleh DPO (UC-18)
        Route::post('/incidents/{id}/timeline/{timelineId}/verify', [IncidentController::class, 'verifyTimeline'])->whereNumber(['id', 'timelineId'])->name('incidents.timeline.verify');
        Route::post('/incidents/{id}/timeline/{timelineId}/reject', [IncidentController::class, 'rejectTimeline'])->whereNumber(['id', 'timelineId'])->name('incidents.timeline.reject');
         // Kustomisasi Kop Surat & Logo Organisasi (Khusus DPO)
        Route::post('/organization/letterhead', [OrganizationController::class, 'updateLetterhead'])->name('organization.letterhead.update');

        // Penugasan IT Staff pada Insiden (UC-16) - Khusus DPO
        Route::post('/incidents/{id}/assignments', [IncidentController::class, 'assignStaff'])->whereNumber('id')->name('incidents.assignments.store');
        Route::post('/incidents/{id}/assignments/{assignmentId}/revoke', [IncidentController::class, 'revokeStaff'])->whereNumber(['id', 'assignmentId'])->name('incidents.assignments.revoke');
    });

    // Detail Insiden, Bukti, dan Linimasa (UC-04 & UC-05) - Semua Pengguna Terautentikasi
    Route::get('/incidents/{id}', [IncidentController::class, 'show'])->whereNumber('id')->name('incidents.show');
    Route::get('/incidents/{id}/evidence/{evidenceId}/preview', [EvidenceController::class, 'preview'])->whereNumber(['id', 'evidenceId'])->name('incidents.evidence.preview');

    // Logo Organisasi (Terisolasi per Organization)
    Route::get('/organization/{id}/logo', [OrganizationController::class, 'showLogo'])->whereNumber('id')->name('organization.logo');

    // Halaman Panduan Hukum, Batasan AI, & FAQ (UC-27 & RF-37)
    Route::get('/faq', [LandingController::class, 'faq'])->name('faq.index');
});


