<?php

// php -d extension=pdo_pgsql tests/proyek3-check.php [absolute Laravel repo path]
$root = $argv[1] ?? dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection('proyek3');
$check = function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$check($db->getDriverName() === 'pgsql', 'Expected PostgreSQL');
$check($db->table('jenis_sampah')->count() === 14, 'Expected 14 official types');
$check($db->table('jenis_sampah')->where('satuan', 'kg')->count() === 14, 'Expected kg for all current types');
$check((int)$db->table('jenis_sampah')->where('nama','Minyak Jelantah Bersih')->value('harga_jual') === 6000, 'Clean oil sale price must be 6000/kg');
$check($db->table('roles')->where('guard_name', 'web')->count() === 3, 'Expected 3 web roles');
// Roll back all writes; verify PostgreSQL constraints, not just PHP validation.
$db->beginTransaction();
try {
    $user = $db->table('users')->insertGetId(['nama' => 'Constraint check', 'email' => 'check-'.bin2hex(random_bytes(8)).'@example.test']);
    $db->table('saldo_nasabah')->insert(['user_id' => $user]);
    $db->statement('SAVEPOINT negative_balance');
    $rejected = false;
    try {
        $db->table('saldo_nasabah')->where('user_id', $user)->update(['tersedia' => -1]);
    } catch (Illuminate\Database\QueryException $e) {
        $rejected = $e->getCode() === '23514';
        $db->statement('ROLLBACK TO SAVEPOINT negative_balance');
    }
    $check($rejected, 'Database must reject negative balances');
    $db->statement('SAVEPOINT cancelled_without_reason');
    $rejected = false;
    try {
        $db->table('setoran')->insert(['kode' => 'CHECK', 'nasabah_id' => $user, 'petugas_id' => $user, 'status' => 'DIBATALKAN']);
    } catch (Illuminate\Database\QueryException $e) {
        $rejected = $e->getCode() === '23514';
        $db->statement('ROLLBACK TO SAVEPOINT cancelled_without_reason');
    }
    $check($rejected, 'Database must reject cancellation without reason/time');
} finally {
    $db->rollBack();
}
echo "PASS: PostgreSQL connection, official catalog, shared roles, negative balance and cancellation constraints; writes rolled back.\n";
