<?php

namespace Tests\Feature;

use App\Models\BankSampah;
use App\Models\DetailTransaksiSampah;
use App\Models\HargaSampah;
use App\Models\Nasabah;
use App\Models\PenarikanSaldo;
use App\Models\Petugas;
use App\Models\Saldo;
use App\Models\TransaksiPenyetoran;
use App\Models\User;
use App\Services\PenarikanSaldoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminAuthenticationAndWithdrawalsTest extends TestCase
{
    use RefreshDatabase;

    private int $userSequence = 0;

    public function test_admin_login_uses_the_filament_session_guard_and_dashboard_route(): void
    {
        $admin = $this->createUser('admin');
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Verifikasi keamanan')
            ->assertSee(route('captcha.image'), false);
        $captchaAnswer = session('login_captcha_answer');
        $captchaResponse = $this->get(route('captcha.image'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=utf-8');
        preg_match_all('/<text\b[^>]*>(\d)<\/text>/', $captchaResponse->getContent(), $captchaDigits);
        $this->assertSame($captchaAnswer, implode('', $captchaDigits[1]));

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
            'remember' => 'on',
            'captcha_answer' => $captchaAnswer,
        ]);

        $response->assertRedirect(route('filament.admin.pages.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get(route('filament.admin.pages.dashboard'))->assertOk();
    }

    public function test_guests_are_sent_to_the_welcome_login_before_accessing_the_admin_panel(): void
    {
        $this->get(route('filament.admin.pages.dashboard'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertRedirect('/');

        $this->get('/admin/login')->assertNotFound();
    }

    public function test_admin_logout_returns_to_the_welcome_login_page(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->post(route('filament.admin.auth.logout'))
            ->assertRedirect('/');

        $this->assertGuest('web');

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Login Administrator');
    }

    public function test_non_admin_cannot_login_to_the_admin_panel(): void
    {
        $nasabah = $this->createUser('nasabah');
        $this->get('/');

        $response = $this->post('/login', [
            'email' => $nasabah->email,
            'password' => 'password123',
            'captcha_answer' => session('login_captcha_answer'),
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_login_rejects_an_incorrect_captcha_before_authenticating(): void
    {
        $admin = $this->createUser('admin');
        $this->get('/');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
            'captcha_answer' => (int) session('login_captcha_answer') + 1,
        ]);

        $response->assertSessionHasErrors('captcha_answer');
        $this->assertGuest('web');
    }

    public function test_admin_can_print_receipts_for_completed_deposits_and_approved_withdrawals(): void
    {
        $admin = $this->createUser('admin');
        $deposit = $this->createCompletedDeposit();

        $saldo = Saldo::create([
            'id_pengguna' => $deposit->nasabah->id_pengguna,
            'jumlah_saldo' => 10000,
            'jumlah_saldo_ditahan' => 0,
        ]);
        $withdrawal = PenarikanSaldo::create([
            'id_pengguna' => $deposit->nasabah->id_pengguna,
            'id_saldo' => $saldo->id,
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '12345678',
            'tgl_penarikan' => now(),
            'status' => 'disetujui',
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.receipts.deposit.thermal', ['transaction' => $deposit, 'width' => 58]))
            ->assertOk()
            ->assertSeeText('Bukti Setoran Sampah')
            ->assertSee('data:image/png;base64,', false);

        $pdfResponse = $this->actingAs($admin, 'web')
            ->get(route('admin.receipts.deposit.pdf', ['transaction' => $deposit]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $this->actingAs($admin, 'web')
            ->get(route('admin.receipts.withdrawal.thermal', ['withdrawal' => $withdrawal, 'width' => 80]))
            ->assertOk()
            ->assertSeeText('Bukti Persetujuan Tukar Saldo');

        $this->actingAs($admin, 'web')
            ->get(route('admin.receipts.withdrawal.pdf', ['withdrawal' => $withdrawal]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_receipt_routes_require_an_admin_and_only_allow_supported_paper_widths(): void
    {
        $deposit = $this->createCompletedDeposit();

        $this->get(route('admin.receipts.deposit.thermal', ['transaction' => $deposit, 'width' => 58]))
            ->assertRedirect(route('login'));

        $this->actingAs($this->createUser('admin'), 'web')
            ->get('/admin/receipts/deposits/'.$deposit->id.'/thermal/70')
            ->assertNotFound();
    }

    public function test_withdrawal_reserves_funds_and_approval_or_rejection_reconciles_them_once(): void
    {
        $user = $this->createUser('nasabah');
        $saldo = Saldo::create([
            'id_pengguna' => $user->id,
            'jumlah_saldo' => 25000,
            'jumlah_saldo_ditahan' => 0,
        ]);
        $service = app(PenarikanSaldoService::class);

        $approved = $service->ajukan($user->id, [
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '123456',
        ]);

        $this->assertSame(15000.0, (float) $saldo->fresh()->jumlah_saldo);
        $this->assertSame(10000.0, (float) $saldo->fresh()->jumlah_saldo_ditahan);
        $service->setujui($approved->id);
        $this->assertSame('disetujui', $approved->fresh()->status);
        $this->assertSame(0.0, (float) $saldo->fresh()->jumlah_saldo_ditahan);

        $rejected = $service->ajukan($user->id, [
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '123456',
        ]);
        $service->tolak($rejected->id, 'Data rekening tidak valid.');

        $this->assertSame('ditolak', $rejected->fresh()->status);
        $this->assertSame('Data rekening tidak valid.', $rejected->fresh()->alasan_penolakan);
        $this->assertSame(15000.0, (float) $saldo->fresh()->jumlah_saldo);
        $this->assertSame(0.0, (float) $saldo->fresh()->jumlah_saldo_ditahan);
    }

    public function test_only_one_active_withdrawal_can_exist_and_processed_requests_cannot_be_reprocessed(): void
    {
        $user = $this->createUser('nasabah');
        Saldo::create([
            'id_pengguna' => $user->id,
            'jumlah_saldo' => 30000,
            'jumlah_saldo_ditahan' => 0,
        ]);
        $service = app(PenarikanSaldoService::class);

        $withdrawal = $service->ajukan($user->id, [
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '123456',
        ]);

        try {
            $service->ajukan($user->id, [
                'jumlah_tarik' => 10000,
                'metode_bayar' => 'Bank',
                'no_rekening' => '123456',
            ]);
            $this->fail('A second active withdrawal should not be accepted.');
        } catch (ValidationException) {
            $this->assertSame('pending', $withdrawal->fresh()->status);
        }

        $service->setujui($withdrawal->id);

        $this->expectException(ValidationException::class);
        $service->setujui($withdrawal->id);
    }

    private function createUser(string $role): User
    {
        $this->userSequence++;
        $suffix = str_pad((string) $this->userSequence, 2, '0', STR_PAD_LEFT);

        return User::create([
            'nama' => ucfirst($role),
            'email' => $role.$suffix.'@example.test',
            'no_telepon' => '0812345678'.$suffix,
            'password' => Hash::make('password123'),
            'role' => $role,
            'status_akun' => 'aktif',
        ]);
    }

    private function createCompletedDeposit(): TransaksiPenyetoran
    {
        $bank = BankSampah::create([
            'nama_bank' => 'Rumah Hijau',
            'alamat' => 'Alamat Rumah Hijau',
            'status' => 'aktif',
        ]);
        $nasabahUser = $this->createUser('nasabah');
        $petugasUser = $this->createUser('petugas');
        $nasabah = Nasabah::create([
            'id_pengguna' => $nasabahUser->id,
            'id_bank_sampah' => $bank->id,
            'tgl_bergabung' => today(),
        ]);
        $petugas = Petugas::create([
            'id_pengguna' => $petugasUser->id,
            'id_bank_sampah' => $bank->id,
        ]);
        $harga = HargaSampah::create([
            'id_bank_sampah' => $bank->id,
            'jenis_sampah' => 'Botol Plastik',
            'harga_per_kg' => 2000,
            'status' => 'aktif',
        ]);
        $transaction = TransaksiPenyetoran::withoutEvents(fn () => TransaksiPenyetoran::create([
            'id_nasabah' => $nasabah->id,
            'id_bank_sampah' => $bank->id,
            'id_petugas' => $petugas->id,
            'tgl_setor' => now(),
            'total_berat_kg' => 2,
            'total_koin' => 0,
            'status' => 'selesai',
        ]));
        DetailTransaksiSampah::create([
            'id_transaksi' => $transaction->id,
            'id_harga_sampah' => $harga->id,
            'berat_kg' => 2,
            'subtotal' => 4000,
        ]);

        return $transaction;
    }
}
