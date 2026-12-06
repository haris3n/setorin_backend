<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;

class ImportLegacyNasabah extends Command
{
    protected $signature = 'proyek3:import-nasabah {file} {--source=rumah-hijau-legacy} {--apply : Write the validated batch}';
    protected $description = 'Preview/import legacy customers; duplicate names remain separate; revised files require reconciliation';

    public function handle(): int
    {
        $path = realpath($this->argument('file'));
        if (! $path || ! is_file($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xlsx') {
            $this->error('File XLSX tidak ditemukan.');
            return self::FAILURE;
        }
        $source = trim((string) $this->option('source'));
        if (! preg_match('/^[a-zA-Z0-9_-]{1,100}$/', $source)) {
            $this->error('Source harus berupa kode sumber stabil (maksimal 100 karakter).');
            return self::FAILURE;
        }
        $hash = hash_file('sha256', $path);
        $reader = new Reader;
        $rows = []; $errors = []; $numbers = []; $names = []; $phones = [];
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getIndex() !== 0) continue;
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $v = array_map(fn ($cell) => trim((string) $cell->getValue()), $row->getCells());
                    if ($line === 1) {
                        if (array_slice($v, 0, 4) !== ['No.', 'Nama', 'No HP', 'Alamat']) {
                            throw new \RuntimeException('Header harus: No., Nama, No HP, Alamat.');
                        }
                        continue;
                    }
                    if (! array_filter($v, fn ($s) => $s !== '')) continue;
                    [$number, $name, $phone, $address] = array_pad($v, 4, '');
                    if (! ctype_digit($number) || (int) $number < 1 || isset($numbers[$number]) || $name === '' || mb_strlen($name) > 255) {
                        $errors[] = "Baris {$line}: nomor sumber/nama tidak valid atau nomor berulang.";
                        continue;
                    }
                    $numbers[$number] = true;
                    if ($phone !== '') {
                        $phone = preg_replace('/[\s().-]/u', '', $phone);
                        if (str_starts_with($phone, '+62')) $phone = substr($phone, 1);
                        elseif (str_starts_with($phone, '0')) $phone = '62'.substr($phone, 1);
                        if (! preg_match('/^628\d{7,11}$/', $phone)) $errors[] = "Baris {$line}: format HP perlu diperiksa.";
                        $phones[$phone][] = $line;
                    }
                    $names[mb_strtolower(preg_replace('/\s+/u', ' ', $name))][] = $line;
                    $rows[] = ['number' => (int) $number, 'line' => $line, 'nama' => $name,
                        'no_hp' => $phone ?: null, 'alamat' => $address ?: null];
                }
            }
        } catch (\Throwable $e) {
            $this->error('Pembacaan gagal: '.$e->getMessage());
            return self::FAILURE;
        } finally {
            $reader->close();
        }
        if (! $rows) $errors[] = 'Tidak ada data nasabah.';
        $this->table(['Pemeriksaan', 'Jumlah'], [
            ['Baris nasabah', count($rows)],
            ['HP kosong', count(array_filter($rows, fn ($r) => $r['no_hp'] === null))],
            ['Alamat kosong', count(array_filter($rows, fn ($r) => $r['alamat'] === null))],
            ['Kelompok nama sama (tidak digabung)', count(array_filter($names, fn ($r) => count($r) > 1))],
            ['Kelompok HP sama (perlu peninjauan)', count(array_filter($phones, fn ($r) => count($r) > 1))],
        ]);
        foreach ($errors as $error) $this->error($error);
        if ($errors) return self::FAILURE;
        $db = DB::connection('proyek3');
        $existing = $db->table('nasabah_import')->where('source_key', $source)->orWhere('file_hash', $hash)->first();
        if ($existing) {
            if ($existing->file_hash !== $hash) {
                $this->error('Sumber sudah pernah diimpor dengan file berbeda. Rekonsiliasi revisi diperlukan; jangan mengganti source untuk melewati pemeriksaan.');
                return self::FAILURE;
            }
            $this->info('File sudah diimpor. Tidak ada perubahan profil, QR, atau saldo.');
            return self::SUCCESS;
        }
        $conflicts = array_filter($rows, fn ($r) => $db->table('users')->whereRaw('lower(nama) = ?', [mb_strtolower($r['nama'])])->exists()
            || ($r['no_hp'] && $db->table('users')->where('no_hp', $r['no_hp'])->exists()));
        if ($conflicts) {
            $this->error('Ada kecocokan identitas dengan database pada baris: '.implode(', ', array_column($conflicts, 'line')).'. Tinjau sebelum impor; tidak digabung otomatis.');
            return self::FAILURE;
        }
        if (! $this->option('apply')) {
            $this->info('Pratinjau valid. Belum ada data ditulis. Gunakan --apply untuk impor.');
            return self::SUCCESS;
        }
        $db->transaction(function () use ($db, $source, $hash, $rows) {
            $role = $db->table('roles')->where('name', 'nasabah')->where('guard_name', 'web')->first();
            if (! $role) throw new \RuntimeException('Role nasabah/web belum tersedia.');
            $batch = $db->table('nasabah_import')->insertGetId(['source_key' => $source, 'file_hash' => $hash, 'row_count' => count($rows), 'created_at' => now()]);
            foreach ($rows as $r) {
                $id = $db->table('users')->insertGetId(['nama' => $r['nama'], 'email' => null, 'password' => null,
                    'no_hp' => $r['no_hp'], 'alamat' => $r['alamat'], 'aktif' => true,
                    'kode_qr' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
                $db->table('model_has_roles')->insert(['role_id' => $role->id, 'model_type' => 'App\Models\User', 'model_id' => $id]);
                $db->table('saldo_nasabah')->insert(['user_id' => $id, 'tersedia' => 0, 'ditahan' => 0, 'created_at' => now(), 'updated_at' => now()]);
                $db->table('nasabah_import_rows')->insert(['import_id' => $batch, 'source_number' => $r['number'], 'sheet_row' => $r['line'], 'user_id' => $id]);
            }
        });
        $this->info(count($rows).' nasabah berhasil diimpor. Saldo awal pencatatan baru Rp0; saldo historis tidak diimpor.');
        return self::SUCCESS;
    }
}
