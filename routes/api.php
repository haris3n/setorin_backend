<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Nasabah\{ProfilController, TransaksiController, SaldoController, MisiController, AktivitasController, RiwayatTransaksiController, TopUpEwalletController};
use App\Http\Controllers\Api\Petugas\{TransaksiPetugasController, JadwalController};
use App\Http\Controllers\Api\Admin\{PenggunaController, BankSampahController, HargaSampahController, MisiAdminController, PenarikanController, LaporanController};
use App\Http\Controllers\Api\Admin\KontenEdukasiController;
use App\Http\Controllers\Api\Admin\PengumumanController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\Nasabah\DeviceTokenController;
use App\Http\Controllers\Api\Nasabah\PinTransaksiController;

/*
|--------------------------------------------------------------------------
| API Routes - Setor.in
|--------------------------------------------------------------------------
*/

// ============================================================
// PUBLIC — Tidak Butuh Login (dengan rate limiting)
// ============================================================
Route::middleware('throttle:register')->post('/register', [AuthController::class, 'register']);
Route::middleware('throttle:otp')->post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::middleware('throttle:otp')->post('/resend-otp', [AuthController::class, 'resendOtp']);
Route::middleware('throttle:otp')->post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::middleware('throttle:otp')->post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp']);
Route::middleware('throttle:otp')->post('/reset-password', [AuthController::class, 'resetPassword']);
Route::middleware('throttle:login')->post('/login', [AuthController::class, 'login']);

// Alias endpoint auth sesuai kontrak PRD Proyek 3 (/api/auth/...)
Route::prefix('auth')->group(function () {
    Route::middleware('throttle:register')->post('/register', [AuthController::class, 'register']);
    Route::middleware('throttle:otp')->post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::middleware('throttle:otp')->post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::middleware('throttle:otp')->post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::middleware('throttle:otp')->post('/verify-reset-otp', [AuthController::class, 'verifyResetOtp']);
    Route::middleware('throttle:otp')->post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::middleware('throttle:login')->post('/login', [AuthController::class, 'login']);
});

// ============================================================
// PROTECTED — Wajib Login (Sanctum) dengan rate limiting
// ============================================================
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/pengumuman', [\App\Http\Controllers\Api\PengumumanController::class, 'index']);
    Route::middleware('role:nasabah')->post(
        '/v1/chat',
        [ChatController::class, 'store']
    );

    // ── NASABAH ──────────────────────────────────────────────
    Route::middleware('role:nasabah')->prefix('nasabah')->group(function () {
        Route::get('/profil',               [ProfilController::class, 'show']);
        Route::put('/profil',               [ProfilController::class, 'update']);
        Route::get('/notifikasi',           [ProfilController::class, 'notifikasi']);
        Route::get('/aktivitas',            [AktivitasController::class, 'index']);
        Route::get('/edukasi',              [ProfilController::class, 'edukasi']);

        Route::get('/bank-sampah',          [TransaksiController::class, 'listBankSampah']);
        Route::post('/bank-sampah/pilih',   [TransaksiController::class, 'pilihBankSampah']);
        Route::get('/transaksi',            [TransaksiController::class, 'riwayat']);
        Route::get('/riwayat-transaksi',    [RiwayatTransaksiController::class, 'index']);
        Route::post('/laporan-sampah',      [TransaksiController::class, 'laporkanSampah']);

        Route::get('/saldo',                [SaldoController::class, 'show']);
        Route::post('/saldo/set-pin',       [PinTransaksiController::class, 'set']);
        Route::post('/saldo/tukar-koin',    [SaldoController::class, 'tukarKoin']);
        Route::post('/saldo/tarik',         [SaldoController::class, 'ajukanPenarikan']);
        Route::post('/saldo/top-up-ewallet', [TopUpEwalletController::class, 'store']);

        Route::get('/misi',                 [MisiController::class, 'index']);
        Route::post('/misi/{id}/klaim',     [MisiController::class, 'klaim']);

        Route::post('/fcm-token',           [DeviceTokenController::class, 'store']);
    });

    // ── PETUGAS ──────────────────────────────────────────────
    Route::middleware('role:petugas')->prefix('petugas')->group(function () {
        Route::get('/transaksi',              [TransaksiPetugasController::class, 'index']);
        Route::post('/transaksi',             [TransaksiPetugasController::class, 'store']);
        Route::put('/transaksi/{id}/konfirmasi', [TransaksiPetugasController::class, 'konfirmasi']);

        Route::get('/jadwal',                 [JadwalController::class, 'index']);
        Route::put('/jadwal/{id}',            [JadwalController::class, 'update']);
        Route::get('/laporan',                [JadwalController::class, 'laporan']);
    });

    // ── ADMIN ─────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::apiResource('/pengguna',      PenggunaController::class);
        Route::apiResource('/bank-sampah',   BankSampahController::class);
        Route::apiResource('/harga-sampah',  HargaSampahController::class);
        Route::apiResource('/misi',          MisiAdminController::class);
        Route::apiResource('/pengumuman',    PengumumanController::class);

        Route::get('/penarikan',             [PenarikanController::class, 'index']);
        Route::put('/penarikan/{id}/setujui', [PenarikanController::class, 'setujui']);
        Route::put('/penarikan/{id}/tolak',   [PenarikanController::class, 'tolak']);

        Route::get('/laporan',               [LaporanController::class, 'index']);
        Route::get('/laporan/export',         [LaporanController::class, 'export']);
        Route::get('/laporan/export-detail',  [LaporanController::class, 'exportDetail']);

        // di dalam Route::middleware('role:admin')->prefix('admin')
        Route::put('/konten-edukasi/{id}/publish', [KontenEdukasiController::class, 'publish']);
        Route::apiResource('/konten-edukasi', KontenEdukasiController::class);
        Route::apiResource('/konten-edukasi', KontenEdukasiController::class);
        Route::put('/konten-edukasi/{id}/archive', [KontenEdukasiController::class, 'archive']);
        Route::put('/konten-edukasi/{id}/publish', [KontenEdukasiController::class, 'publish']);
        Route::put('/konten-edukasi/{id}/archive', [KontenEdukasiController::class, 'archive']);
    });
});

