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

    $captchaCode = (string) random_int(100000, 999999);
    $request->session()->put('login_captcha_answer', $captchaCode);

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
    ));
});

Route::get('/captcha-image', function (Request $request) {
    $captchaCode = $request->session()->get('login_captcha_answer');

    abort_unless(is_string($captchaCode) && preg_match('/^\d{6}$/', $captchaCode) === 1, 404);

    $captchaSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="76" viewBox="0 0 240 76">'
        .'<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
        .'<stop offset="0" stop-color="#143826"/><stop offset="1" stop-color="#28734a"/>'
        .'</linearGradient></defs>'
        .'<rect width="240" height="76" rx="14" fill="url(#bg)"/>'
        .'<path d="M-10 58C44 5 88 96 145 38S220 17 252 54" fill="none" stroke="#a7f3d0" stroke-opacity=".35" stroke-width="8"/>'
        .'<path d="M-5 18C54 70 95 -4 150 40S220 66 248 12" fill="none" stroke="#facc15" stroke-opacity=".2" stroke-width="5"/>';

    for ($i = 0; $i < 12; $i++) {
        $captchaSvg .= sprintf(
            '<circle cx="%d" cy="%d" r="%d" fill="#fff" fill-opacity=".28"/>',
            random_int(4, 236),
            random_int(5, 71),
            random_int(1, 2),
        );
    }

    foreach (str_split($captchaCode) as $index => $digit) {
        $x = 31 + ($index * 35);
        $rotation = random_int(-12, 12);
        $captchaSvg .= sprintf(
            '<text x="%1$d" y="52" transform="rotate(%2$d %1$d 52)" fill="#fff" font-family="Arial,sans-serif" font-size="38" font-weight="700">%3$s</text>',
            $x,
            $rotation,
            $digit,
        );
    }

    return response($captchaSvg.'</svg>')
        ->header('Content-Type', 'image/svg+xml; charset=utf-8')
        ->header('Cache-Control', 'no-store, private');
})->name('captcha.image');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
        'captcha_answer' => ['required', 'integer', 'digits:6'],
    ], [
        'email.required' => 'Alamat email wajib diisi.',
        'email.email' => 'Format alamat email tidak valid.',
        'password.required' => 'Kata sandi wajib diisi.',
        'captcha_answer.required' => 'Masukkan angka pada gambar CAPTCHA.',
        'captcha_answer.integer' => 'Jawaban CAPTCHA harus berupa angka.',
        'captcha_answer.digits' => 'Masukkan semua 6 angka pada gambar CAPTCHA.',
    ]);

    $expectedCaptchaAnswer = $request->session()->pull('login_captcha_answer');

    if ($expectedCaptchaAnswer === null || ! hash_equals((string) $expectedCaptchaAnswer, (string) $credentials['captcha_answer'])) {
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
