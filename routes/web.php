<?php

use App\Http\Controllers\Admin\ReceiptController;
use App\Models\BankSampah;
use App\Models\DetailTransaksiSampah;
use App\Models\HargaSampah;
use App\Models\KontenEdukasi;
use App\Models\Nasabah;
use App\Models\TransaksiPenyetoran;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function (Request $request) {
    if (Auth::guard('web')->check()) {
        return redirect()->route('filament.admin.pages.dashboard');
    }

    $captchaFirstNumber = random_int(1, 9);
    $captchaSecondNumber = random_int(1, 9);
    $request->session()->put('login_captcha_answer', $captchaFirstNumber + $captchaSecondNumber);

    $stats = [
        'total_nasabah' => 1480,
        'total_bank_sampah' => 45,
        'total_transaksi' => 3890,
        'total_sampah_kg' => 18450,
        'total_saldo_dicairkan' => '54.200.000',
    ];

    $hargaSampah = [];
    $edukasiList = [];

    try {
        if (Schema::hasTable('nasabah')) {
            $countNasabah = Nasabah::count();
            if ($countNasabah > 0) {
                $stats['total_nasabah'] = $countNasabah;
            }
        }
        if (Schema::hasTable('bank_sampah')) {
            $countBank = BankSampah::count();
            if ($countBank > 0) {
                $stats['total_bank_sampah'] = $countBank;
            }
        }
        if (Schema::hasTable('transaksi_penyetoran')) {
            $countTx = TransaksiPenyetoran::count();
            if ($countTx > 0) {
                $stats['total_transaksi'] = $countTx;
            }
        }
        if (Schema::hasTable('detail_transaksi_sampah')) {
            $sumKg = DetailTransaksiSampah::sum('berat_kg');
            if ($sumKg > 0) {
                $stats['total_sampah_kg'] = round($sumKg);
            }
        }
        if (Schema::hasTable('harga_sampah')) {
            $hargaSampah = HargaSampah::where('status', 'aktif')->take(6)->get();
        }
        if (Schema::hasTable('konten_edukasi')) {
            $edukasiList = KontenEdukasi::where('status', 'published')->latest()->take(3)->get();
        }
    } catch (Throwable $e) {
        // Fallback gracefully if database or tables are not initialized yet
    }

    return view('welcome', compact(
        'stats',
        'hargaSampah',
        'edukasiList',
        'captchaFirstNumber',
        'captchaSecondNumber',
    ));
});

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
        'captcha_answer' => ['required', 'integer', 'min:0'],
    ], [
        'email.required' => 'Alamat email wajib diisi.',
        'email.email' => 'Format alamat email tidak valid.',
        'password.required' => 'Kata sandi wajib diisi.',
        'captcha_answer.required' => 'Jawab pertanyaan CAPTCHA.',
        'captcha_answer.integer' => 'Jawaban CAPTCHA harus berupa angka.',
    ]);

    $expectedCaptchaAnswer = $request->session()->pull('login_captcha_answer');

    if ($expectedCaptchaAnswer === null || (int) $credentials['captcha_answer'] !== (int) $expectedCaptchaAnswer) {
        return back()->withErrors([
            'captcha_answer' => 'Jawaban CAPTCHA tidak benar. Silakan coba lagi.',
        ]);
    }

    $user = User::where('email', $credentials['email'])->first();

    if (! $user || ! Hash::check($credentials['password'], $user->password)) {
        return back()->withErrors([
            'email' => 'Email atau kata sandi admin tidak sesuai.',
        ]);
    }

    $panel = Filament::getDefaultPanel();

    if (! $user->canAccessPanel($panel)) {
        return back()->withErrors([
            'email' => 'Akun ini tidak memiliki akses ke panel Filament.',
        ]);
    }

    Auth::guard('web')->login($user, $request->boolean('remember'));
    $request->session()->regenerate();

    return redirect()->route('filament.admin.pages.dashboard');
})->name('login.post');

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');

Route::get('/login', fn () => redirect('/'))->name('login');

Route::middleware('auth:web')->prefix('admin/receipts')->name('admin.receipts.')->group(function () {
    Route::get('/deposits/{transaction}/thermal/{width}', [ReceiptController::class, 'depositThermal'])
        ->whereIn('width', ['58', '80'])
        ->name('deposit.thermal');
    Route::get('/deposits/{transaction}/pdf', [ReceiptController::class, 'depositPdf'])
        ->name('deposit.pdf');
    Route::get('/withdrawals/{withdrawal}/thermal/{width}', [ReceiptController::class, 'withdrawalThermal'])
        ->whereIn('width', ['58', '80'])
        ->name('withdrawal.thermal');
    Route::get('/withdrawals/{withdrawal}/pdf', [ReceiptController::class, 'withdrawalPdf'])
        ->name('withdrawal.pdf');
});
