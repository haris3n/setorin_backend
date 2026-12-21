<?php

namespace App\Http\Controllers\Api\Auth;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Models\Nasabah;
use App\Models\OtpCode;
use App\Models\Saldo;
use App\Models\User;
use App\Services\OtpService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    // Konfigurasi login attempt limiting
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_MINUTES = 15;

    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * POST /api/register | POST /api/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (empty($input['no_telepon']) && ! empty($input['no_hp'])) {
            $input['no_telepon'] = $input['no_hp'];
        }

        $emailRules = ['required', 'email', 'unique:users,email'];
        $phoneRules = ['required', 'string', 'max:30', 'unique:users,no_telepon'];

        if (Schema::hasTable('pengguna')) {
            $emailRules[] = 'unique:pengguna,email';
            $phoneRules[] = 'unique:pengguna,no_telepon';
        }

        $validator = Validator::make($input, [
            'nama' => 'required|string|max:255',
            'email' => $emailRules,
            'no_telepon' => $phoneRules,
            'password' => 'required|string|min:6|confirmed',
            'alamat' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Data registrasi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Gunakan Database Transaction agar akun tidak menggantung jika email OTP gagal dikirim
            $result = DB::transaction(function () use ($input) {
                $user = User::create([
                    'nama' => $input['nama'],
                    'email' => $input['email'],
                    'no_telepon' => $input['no_telepon'],
                    'no_hp' => $input['no_telepon'],
                    'password' => Hash::make($input['password']),
                    'alamat' => $input['alamat'] ?? null,
                    'role' => 'nasabah',
                    'status_akun' => 'pending',
                    'aktif' => false,
                ]);

                $otpResult = $this->otpService->send($user, OtpCode::TUJUAN_REGISTRASI);

                return [
                    'user' => $user,
                    'otp' => $otpResult,
                ];
            });
        } catch (OtpException $e) {
            return $this->otpErrorResponse($e);
        }

        return response()->json([
            'status' => true,
            'message' => 'Registrasi berhasil. Kode OTP telah dikirim ke email Anda.',
            'data' => [
                'email' => $result['user']->email,
                'expired_in_seconds' => $result['otp']['expired_in_seconds'],
                'resend_after_seconds' => $result['otp']['resend_after_seconds'],
            ],
        ], 201);
    }

    /**
     * POST /api/resend-otp | POST /api/auth/resend-otp
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }

        $validator = Validator::make($input, [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Email tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $input['email'])->first();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        if ($user->status_akun === 'aktif') {
            return response()->json([
                'status' => false,
                'message' => 'Akun Anda sudah aktif. Silakan langsung login.',
            ], 422);
        }

        try {
            $otpResult = $this->otpService->send($user, OtpCode::TUJUAN_REGISTRASI);
        } catch (OtpException $e) {
            return $this->otpErrorResponse($e);
        }

        return response()->json([
            'status' => true,
            'message' => 'Kode OTP baru telah dikirim ke email Anda.',
            'data' => [
                'email' => $user->email,
                'expired_in_seconds' => $otpResult['expired_in_seconds'],
                'resend_after_seconds' => $otpResult['resend_after_seconds'],
            ],
        ]);
    }

    /**
     * POST /api/verify-otp | POST /api/auth/verify-otp
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (empty($input['kode_otp']) && ! empty($input['otp'])) {
            $input['kode_otp'] = $input['otp'];
        }
        if (isset($input['kode_otp'])) {
            $input['kode_otp'] = trim((string) $input['kode_otp']);
        }

        $validator = Validator::make($input, [
            'email' => 'required|email',
            'kode_otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Data verifikasi OTP tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $input['email'])->first();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

<<<<<<< HEAD
        if ($user->status_akun === 'aktif') {
            return response()->json([
                'status' => false,
                'message' => 'Akun Anda sudah aktif. Silakan langsung login.',
            ], 422);
        }

        try {
            $this->otpService->verify($user->email, $input['kode_otp'], OtpCode::TUJUAN_REGISTRASI);
        } catch (OtpException $e) {
            return $this->otpErrorResponse($e);
        }

        return DB::transaction(function () use ($user) {
            $user->update([
                'status_akun' => 'aktif',
                'aktif' => true,
                'email_verified_at' => now(),
                'kode_qr' => $user->kode_qr ?: (string) Str::uuid(),
            ]);

            Role::firstOrCreate([
                'name' => 'nasabah',
                'guard_name' => 'web',
            ]);

            if (! $user->hasRole('nasabah')) {
                $user->assignRole('nasabah');
            }

            // Inisialisasi data Nasabah & Saldo awal (skema legacy & proyek 3)
            if (Schema::hasTable('nasabah')) {
                Nasabah::firstOrCreate(
                    ['id_pengguna' => $user->id],
                    ['tgl_bergabung' => now()->toDateString()]
                );
            }

            if (Schema::hasTable('saldo')) {
                Saldo::firstOrCreate(
                    ['id_pengguna' => $user->id],
                    [
                        'jumlah_saldo' => 0,
                        'tgl_update' => now(),
                    ]
                );
            }

            if (Schema::hasTable('saldo_nasabah')) {
                DB::table('saldo_nasabah')->insertOrIgnore([
                    'user_id' => $user->id,
                    'tersedia' => 0,
                    'ditahan' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
=======
            // Inisialisasi data Nasabah & Saldo awal
            Nasabah::firstOrCreate(
                ['id_pengguna' => $user->id],
                ['tgl_bergabung' => now()->toDateString()]
            );
            Saldo::firstOrCreate(
                ['id_pengguna' => $user->id],
                ['jumlah_saldo' => 0]
            );
>>>>>>> dj

            return response()->json([
                'status' => true,
                'message' => 'Akun berhasil diverifikasi. Silakan login.',
                'data' => [
                    'email' => $user->email,
                    'kode_qr' => $user->kode_qr,
                ],
            ]);
        });
    }

    /**
     * POST /api/forgot-password | POST /api/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }

        $validator = Validator::make($input, [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Email tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $input['email'])->first();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        if ($user->status_akun !== 'aktif') {
            return response()->json([
                'status' => false,
                'message' => 'Akun Anda belum aktif. Silakan verifikasi akun terlebih dahulu.',
            ], 422);
        }

        if (! empty($user->google_id) && empty($user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Akun ini terdaftar melalui Google. Silakan masuk menggunakan akun Google Anda.',
            ], 422);
        }

        try {
            $otpResult = $this->otpService->send($user, OtpCode::TUJUAN_LUPA_PASSWORD);
        } catch (OtpException $e) {
            return $this->otpErrorResponse($e);
        }

        return response()->json([
            'status' => true,
            'message' => 'Kode OTP reset kata sandi telah dikirim ke email Anda.',
            'data' => [
                'email' => $user->email,
                'expired_in_seconds' => $otpResult['expired_in_seconds'],
                'resend_after_seconds' => $otpResult['resend_after_seconds'],
            ],
        ]);
    }

    /**
     * POST /api/verify-reset-otp | POST /api/auth/verify-reset-otp
     */
    public function verifyResetOtp(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (empty($input['kode_otp']) && ! empty($input['otp'])) {
            $input['kode_otp'] = $input['otp'];
        }
        if (isset($input['kode_otp'])) {
            $input['kode_otp'] = trim((string) $input['kode_otp']);
        }

        $validator = Validator::make($input, [
            'email' => 'required|email',
            'kode_otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Data verifikasi OTP tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $input['email'])->first();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        try {
            $this->otpService->verify($user->email, $input['kode_otp'], OtpCode::TUJUAN_LUPA_PASSWORD);
        } catch (OtpException $e) {
            return $this->otpErrorResponse($e);
        }

        $plainResetToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($plainResetToken),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Kode OTP valid. Silakan buat kata sandi baru Anda.',
            'data' => [
                'email' => $user->email,
                'reset_token' => $plainResetToken,
                'expired_in_seconds' => 600,
            ],
        ]);
    }

    /**
     * POST /api/reset-password | POST /api/auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $input = $request->all();
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (empty($input['kode_otp']) && ! empty($input['otp'])) {
            $input['kode_otp'] = $input['otp'];
        }
        if (isset($input['kode_otp'])) {
            $input['kode_otp'] = trim((string) $input['kode_otp']);
        }

        $validator = Validator::make($input, [
            'email' => 'required|email',
            'reset_token' => 'nullable|string',
            'kode_otp' => 'nullable|digits:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Data reset kata sandi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (empty($input['reset_token']) && empty($input['kode_otp'])) {
            return response()->json([
                'status' => false,
                'message' => 'Token reset atau kode OTP wajib disertakan.',
            ], 422);
        }

        $user = User::where('email', $input['email'])->first();

        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        if (! empty($input['reset_token'])) {
            $tokenRow = DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->first();

            $isExpired = ! $tokenRow
                || empty($tokenRow->created_at)
                || Carbon::parse($tokenRow->created_at)->addMinutes(10)->isPast();

            if ($isExpired || ! Hash::check((string) $input['reset_token'], (string) $tokenRow->token)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Sesi reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta OTP baru.',
                ], 422);
            }
        } else {
            try {
                $this->otpService->verify($user->email, (string) $input['kode_otp'], OtpCode::TUJUAN_LUPA_PASSWORD);
            } catch (OtpException $e) {
                return $this->otpErrorResponse($e);
            }
        }

        DB::transaction(function () use ($user, $input) {
            $user->update([
                'password' => Hash::make($input['password']),
            ]);

            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->delete();

            // Cabut token sesi lama agar login ulang memakai kata sandi baru
            $user->tokens()->delete();
        });

        $this->resetLoginAttempts($user->email);

        return response()->json([
            'status' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.',
        ]);
    }

    /**
     * POST /api/login | POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim((string) $request->email));
        $user = User::where('email', $email)->first();

        // Cek apakah akun terkunci karena terlalu banyak percobaan login
        $lockoutKey = 'login_attempts:'.$email;
        $lockedUntil = Cache::get($lockoutKey.':locked');

        if ($lockedUntil && now()->lt(Carbon::parse($lockedUntil))) {
            $remainingMinutes = Carbon::parse($lockedUntil)->diffInMinutes(now()) + 1;

            return response()->json([
                'status' => false,
                'message' => "Akun terkunci. Coba lagi dalam {$remainingMinutes} menit.",
                'locked' => true,
                'locked_until' => $lockedUntil,
            ], 429);
        }

        // Verifikasi kredensial
        if (! $user || ! Hash::check($request->password, (string) $user->password)) {
            $this->incrementLoginAttempts($email);

            return response()->json([
                'status' => false,
                'message' => 'Kredensial yang Anda berikan salah.',
            ], 401);
        }

        // Cek status akun
        if ($user->status_akun !== 'aktif') {
            return response()->json([
                'status' => false,
                'message' => 'Akun Anda belum aktif. Silakan lakukan verifikasi OTP.',
            ], 403);
        }

        // Reset login attempts setelah berhasil login
        $this->resetLoginAttempts($email);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login berhasil.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'nama' => $user->nama,
                'email' => $user->email,
                'role' => $user->role,
                'status_akun' => $user->status_akun,
                'kode_qr' => $user->kode_qr,
            ],
        ]);
    }

    /**
     * POST /api/logout | POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Berhasil keluar dari sistem.',
        ]);
    }

    private function otpErrorResponse(OtpException $exception): JsonResponse
    {
        return response()->json(array_merge([
            'status' => false,
            'message' => $exception->getMessage(),
        ], $exception->meta), $exception->statusCode);
    }

    /**
     * Tambah percobaan login gagal
     */
    private function incrementLoginAttempts(string $email): void
    {
        $key = 'login_attempts:'.$email;
        $lockedKey = $key.':locked';

        $attempts = Cache::get($key, 0) + 1;
        Cache::put($key, $attempts, now()->addMinutes(self::LOCKOUT_MINUTES));

        // Jika mencapai batas max, kunci akun
        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $lockedUntil = now()->addMinutes(self::LOCKOUT_MINUTES);
            Cache::put($lockedKey, $lockedUntil, now()->addMinutes(self::LOCKOUT_MINUTES));
        }
    }

    /**
     * Reset percobaan login
     */
    private function resetLoginAttempts(string $email): void
    {
        $key = 'login_attempts:'.$email;
        $lockedKey = $key.':locked';

        Cache::forget($key);
        Cache::forget($lockedKey);
    }
}
