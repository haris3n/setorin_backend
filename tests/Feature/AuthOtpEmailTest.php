<?php

namespace Tests\Feature;

use App\Mail\OtpVerificationMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AuthOtpEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sends_otp_email_stores_hashed_otp_and_activates_user_on_verification(): void
    {
        Mail::fake();

        $capturedOtp = null;

        $response = $this->postJson('/api/register', [
            'nama' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
            'no_telepon' => '081234567890',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'alamat' => 'Jl. Melati No. 1',
        ]);

        $response->assertCreated()
            ->assertJson([
                'status' => true,
                'data' => [
                    'email' => 'budi@example.com',
                    'expired_in_seconds' => 300,
                    'resend_after_seconds' => 60,
                ],
            ])
            ->assertJsonMissingPath('otp_dev');

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('budi@example.com')
                && strlen($mail->otpCode) === 6
                && ctype_digit($mail->otpCode)
                && $mail->expiryMinutes === OtpCode::EXPIRY_MINUTES;
        });

        $this->assertNotNull($capturedOtp);

        $otpRecord = OtpCode::where('email', 'budi@example.com')->first();
        $this->assertNotNull($otpRecord);
        $this->assertNotSame($capturedOtp, $otpRecord->kode_hash);
        $this->assertTrue(Hash::check($capturedOtp, $otpRecord->kode_hash));

        // Belum bisa login sebelum OTP diverifikasi
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'secret123',
        ])->assertForbidden();

        // Verifikasi OTP
        $verifyResponse = $this->postJson('/api/verify-otp', [
            'email' => 'budi@example.com',
            'kode_otp' => $capturedOtp,
        ]);

        $verifyResponse->assertOk()
            ->assertJson([
                'status' => true,
                'data' => [
                    'email' => 'budi@example.com',
                ],
            ]);

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame('aktif', $user->status_akun);
        $this->assertTrue($user->aktif);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->kode_qr);
        $this->assertTrue($user->hasRole('nasabah'));
        $this->assertDatabaseHas('nasabah', ['id_pengguna' => $user->id]);
        $this->assertDatabaseHas('saldo', ['id_pengguna' => $user->id]);
        $this->assertDatabaseHas('saldo_nasabah', ['user_id' => $user->id]);
        $this->assertNotNull($otpRecord->fresh()->digunakan_at);

        // Setelah verifikasi, login berhasil
        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'user' => ['id', 'email', 'kode_qr']]);
    }

    public function test_prd_auth_route_aliases_and_field_aliases_work(): void
    {
        Mail::fake();

        $capturedOtp = null;

        $this->postJson('/api/auth/register', [
            'nama' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'no_hp' => '081299998888',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertCreated();

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('siti@example.com');
        });

        $this->postJson('/api/auth/verify-otp', [
            'email' => 'siti@example.com',
            'otp' => $capturedOtp,
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.com',
            'no_telepon' => '081299998888',
            'no_hp' => '081299998888',
            'status_akun' => 'aktif',
        ]);
    }

    public function test_otp_locks_after_five_wrong_attempts(): void
    {
        Mail::fake();

        $capturedOtp = null;

        $this->postJson('/api/register', [
            'nama' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'no_telepon' => '081300001111',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return true;
        });

        $wrongOtp = $capturedOtp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->postJson('/api/verify-otp', [
                'email' => 'andi@example.com',
                'kode_otp' => $wrongOtp,
            ])->assertStatus(422)
                ->assertJson(['sisa_percobaan' => 5 - $attempt]);
        }

        // Percobaan salah ke-5 mengunci OTP dengan status 429
        $this->postJson('/api/verify-otp', [
            'email' => 'andi@example.com',
            'kode_otp' => $wrongOtp,
        ])->assertStatus(429)
            ->assertJson(['sisa_percobaan' => 0]);

        // Meski memasukkan kode yang benar setelah batas tercapai, tetap ditolak
        $this->postJson('/api/verify-otp', [
            'email' => 'andi@example.com',
            'kode_otp' => $capturedOtp,
        ])->assertStatus(429);
    }

    public function test_expired_otp_is_rejected(): void
    {
        Mail::fake();

        $capturedOtp = null;

        $this->postJson('/api/register', [
            'nama' => 'Rina Putri',
            'email' => 'rina@example.com',
            'no_telepon' => '081322223333',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return true;
        });

        $this->travel(6)->minutes();

        $this->postJson('/api/verify-otp', [
            'email' => 'rina@example.com',
            'kode_otp' => $capturedOtp,
        ])->assertStatus(422);
    }

    public function test_resend_otp_enforces_cooldown_and_invalidates_previous_code(): void
    {
        Mail::fake();

        $sentCodes = [];

        $this->postJson('/api/register', [
            'nama' => 'Dedi Kurniawan',
            'email' => 'dedi@example.com',
            'no_telepon' => '081344445555',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated();

        // Kirim ulang sebelum 60 detik harus ditolak 429 dengan retry_after
        $this->postJson('/api/resend-otp', [
            'email' => 'dedi@example.com',
        ])->assertStatus(429)
            ->assertJsonStructure(['status', 'message', 'retry_after']);

        $this->travel(61)->seconds();

        $this->postJson('/api/auth/resend-otp', [
            'email' => 'dedi@example.com',
        ])->assertOk()
            ->assertJson(['status' => true]);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$sentCodes) {
            $sentCodes[] = $mail->otpCode;

            return $mail->hasTo('dedi@example.com');
        });

        $this->assertCount(2, $sentCodes);
        [$firstOtp, $secondOtp] = $sentCodes;

        // Kode lama tidak berlaku lagi jika berbeda dengan kode baru
        if ($firstOtp !== $secondOtp) {
            $this->postJson('/api/verify-otp', [
                'email' => 'dedi@example.com',
                'kode_otp' => $firstOtp,
            ])->assertStatus(422);
        }

        // Kode baru berhasil memverifikasi akun
        $this->postJson('/api/verify-otp', [
            'email' => 'dedi@example.com',
            'kode_otp' => $secondOtp,
        ])->assertOk();

        // Pastikan hanya ada 2 record OTP untuk email tersebut
        $this->assertSame(2, DB::table('otp_codes')->where('email', 'dedi@example.com')->count());
    }

    public function test_register_rolls_back_user_when_mail_delivery_fails(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('gagal@example.com')
            ->andThrow(new RuntimeException('SMTP authentication token expired'));

        $this->postJson('/api/register', [
            'nama' => 'Gagal Kirim',
            'email' => 'gagal@example.com',
            'no_telepon' => '081366667777',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(503)
            ->assertJson(['status' => false]);

        $this->assertDatabaseMissing('users', ['email' => 'gagal@example.com']);
        $this->assertDatabaseMissing('otp_codes', ['email' => 'gagal@example.com']);
    }

    public function test_otp_test_mail_artisan_command_sends_verification_email(): void
    {
        Mail::fake();

        $this->artisan('otp:test-mail', ['email' => 'tester@example.com'])
            ->assertExitCode(0);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) {
            return $mail->hasTo('tester@example.com');
        });
    }

    public function test_forgot_password_two_step_otp_flow_resets_password_and_allows_login(): void
    {
        Mail::fake();

        $user = User::create([
            'nama' => 'Haris Uji',
            'email' => 'haris.reset@example.com',
            'no_telepon' => '081377778888',
            'no_hp' => '081377778888',
            'password' => Hash::make('oldpassword123'),
            'role' => 'nasabah',
            'status_akun' => 'aktif',
            'aktif' => true,
        ]);

        $capturedOtp = null;

        $this->postJson('/api/forgot-password', [
            'email' => 'Haris.Reset@Example.com',
        ])->assertOk()
            ->assertJson([
                'status' => true,
                'data' => [
                    'email' => 'haris.reset@example.com',
                    'expired_in_seconds' => 300,
                    'resend_after_seconds' => 60,
                ],
            ]);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('haris.reset@example.com')
                && $mail->purpose === OtpCode::TUJUAN_LUPA_PASSWORD;
        });

        // Jeda kirim ulang 60 detik harus berlaku untuk lupa password
        $this->postJson('/api/forgot-password', [
            'email' => 'haris.reset@example.com',
        ])->assertStatus(429)
            ->assertJsonStructure(['retry_after']);

        // Langkah 2: verifikasi OTP reset menghasilkan reset_token
        $verifyResponse = $this->postJson('/api/verify-reset-otp', [
            'email' => 'haris.reset@example.com',
            'kode_otp' => $capturedOtp,
        ])->assertOk()
            ->assertJsonStructure(['status', 'message', 'data' => ['email', 'reset_token', 'expired_in_seconds']]);

        $resetToken = $verifyResponse->json('data.reset_token');
        $this->assertNotEmpty($resetToken);

        // Langkah 3: set password baru dengan reset_token
        $this->postJson('/api/reset-password', [
            'email' => 'haris.reset@example.com',
            'reset_token' => $resetToken,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk()
            ->assertJson(['status' => true]);

        // Token reset hanya berlaku satu kali
        $this->postJson('/api/reset-password', [
            'email' => 'haris.reset@example.com',
            'reset_token' => $resetToken,
            'password' => 'anotherpass123',
            'password_confirmation' => 'anotherpass123',
        ])->assertStatus(422);

        // Password lama ditolak, password baru berhasil login
        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'oldpassword123',
        ])->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'newpassword123',
        ])->assertOk()
            ->assertJsonStructure(['access_token']);
    }

    public function test_forgot_password_one_step_prd_alias_resets_password_with_otp(): void
    {
        Mail::fake();

        User::create([
            'nama' => 'Dina PRD',
            'email' => 'dina.reset@example.com',
            'no_telepon' => '081399990000',
            'no_hp' => '081399990000',
            'password' => Hash::make('passlama123'),
            'role' => 'nasabah',
            'status_akun' => 'aktif',
            'aktif' => true,
        ]);

        $capturedOtp = null;

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'dina.reset@example.com',
        ])->assertOk();

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('dina.reset@example.com');
        });

        $this->postJson('/api/auth/reset-password', [
            'email' => 'dina.reset@example.com',
            'kode_otp' => $capturedOtp,
            'password' => 'passbaru123',
            'password_confirmation' => 'passbaru123',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'dina.reset@example.com',
            'password' => 'passbaru123',
        ])->assertOk();
    }
}
