<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection('proyek3');
$file = $argv[1] ?? throw new RuntimeException('Pass the audited XLSX path.');
$check = function ($ok, $message) { if (! $ok) throw new RuntimeException($message); };
$counts = fn () => [$db->table('users')->count(), $db->table('saldo_nasabah')->count(), $db->table('mutasi_saldo')->count()];
$before = $counts();
$alreadyImported = $db->table('nasabah_import')->where('file_hash', hash_file('sha256', $file))->exists();
$db->beginTransaction();
try {
    $args = ['file'=>$file];
    $check(Illuminate\Support\Facades\Artisan::call('proyek3:import-nasabah', $args) === 0, 'Preview failed');
    $check($counts() === $before, 'Preview wrote data');
    $check(Illuminate\Support\Facades\Artisan::call('proyek3:import-nasabah', $args + ['--apply'=>true]) === 0, 'Import failed');
    $after = $counts();
    $check($after === ($alreadyImported ? $before : [$before[0]+74,$before[1]+74,$before[2]]), 'Unexpected counts');
    $batch=$db->table('nasabah_import')->where('file_hash',hash_file('sha256',$file))->value('id');
    $ids=$db->table('nasabah_import_rows')->where('import_id',$batch)->pluck('user_id');
    $check($db->table('users')->whereIn('id',$ids)->whereNull('email')->whereNull('password')->count()===74,'Invented login identity');
    $check($db->table('users')->whereIn('id',$ids)->distinct()->count('kode_qr')===74,'QR not unique');
    $db->table('saldo_nasabah')->where('user_id',$ids[0])->update(['tersedia'=>12345]);
    $check(Illuminate\Support\Facades\Artisan::call('proyek3:import-nasabah', $args + ['--apply'=>true]) === 0,'Repeat failed');
    $check($counts()===$after,'Repeat duplicated data');
    $check((int)$db->table('saldo_nasabah')->where('user_id',$ids[0])->value('tersedia')===12345,'Repeat reset balance');
    echo "PASS: preview read-only; 74 profiles/unique QR; no login credentials; repeat preserves counts and balance. All test writes rolled back.\n";
} finally {
    $db->rollBack();
}
