<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\IncidentController;
use Illuminate\Support\Facades\Route;

// Redirect root ke dashboard atau login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Autentikasi Pengguna (UC-01 & UC-02)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Area Terproteksi (Login Diperlukan)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Utama & Daftar Insiden (UC-13)
    Route::get('/dashboard', [IncidentController::class, 'index'])->name('dashboard');
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');

    // Pelaporan Insiden & Unggah Bukti (UC-03 & UC-04) - Khusus DPO & IT Staff
    Route::middleware('role:DPO,IT_STAFF')->group(function () {
        Route::get('/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
        Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
        Route::post('/incidents/{id}/evidence', [EvidenceController::class, 'store'])->whereNumber('id')->name('incidents.evidence.store');
    });

    // Detail Insiden, Bukti, dan Linimasa (UC-04 & UC-05) - Semua Pengguna Terautentikasi
    Route::get('/incidents/{id}', [IncidentController::class, 'show'])->whereNumber('id')->name('incidents.show');
});

