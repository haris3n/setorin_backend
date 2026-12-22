<?php

namespace App\Services;

use App\Models\AktivitasAdmin;
use App\Models\JenisSampah;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminSyncService
{
    public static function logActivity(
        ?int $adminId,
        string $jenis,
        string $deskripsi,
        ?string $modul = null,
        ?int $dataId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null
    ): void {
        if (! $adminId || ! Schema::hasTable('aktivitas_admin')) {
            return;
        }

        AktivitasAdmin::log(
            idPengguna: $adminId,
            jenis: $jenis,
            deskripsi: $deskripsi,
            modul: $modul,
            dataId: $dataId,
            dataLama: $dataLama,
            dataBaru: $dataBaru
        );
    }

    public static function logPriceChange(
        ?int $adminId,
        JenisSampah $record,
        ?int $oldBuy,
        ?int $oldSell,
        bool $isCreate = false
    ): void {
        if (Schema::hasTable('riwayat_harga')) {
            DB::table('riwayat_harga')->insert([
                'jenis_sampah_id' => $record->id,
                'harga_beli_lama' => $oldBuy,
                'harga_beli_baru' => (int) $record->harga_beli,
                'harga_jual_lama' => $oldSell,
                'harga_jual_baru' => $record->harga_jual !== null ? (int) $record->harga_jual : null,
                'diubah_oleh' => $adminId,
                'created_at' => now(),
            ]);
        }

        self::logActivity(
            adminId: $adminId,
            jenis: $isCreate ? 'create' : 'update',
            deskripsi: ($isCreate ? 'Menambahkan' : 'Memperbarui') . " harga {$record->nama} (beli: Rp" . number_format($record->harga_beli, 0, ',', '.') . "/{$record->satuan})",
            modul: 'harga_sampah',
            dataId: $record->id,
            dataLama: $isCreate ? null : ['harga_beli' => $oldBuy, 'harga_jual' => $oldSell],
            dataBaru: ['harga_beli' => (int) $record->harga_beli, 'harga_jual' => $record->harga_jual]
        );
    }

    public static function notifyActiveNasabah(string $tipe, string $judul, string $isi, array $data = []): void
    {
        if (! Schema::hasTable('notifikasi')) {
            return;
        }

        $nasabahIds = User::query()
            ->where('role', 'nasabah')
            ->where('aktif', true)
            ->pluck('id');

        if ($nasabahIds->isEmpty()) {
            return;
        }

        $now = now();
        $hasUserId = Schema::hasColumn('notifikasi', 'user_id');
        $hasIsi = Schema::hasColumn('notifikasi', 'isi');
        $hasData = Schema::hasColumn('notifikasi', 'data');
        $hasIdPengguna = Schema::hasColumn('notifikasi', 'id_pengguna');
        $hasPesan = Schema::hasColumn('notifikasi', 'pesan');
        $hasStatusNotif = Schema::hasColumn('notifikasi', 'status_notifikasi');

        $rows = [];
        foreach ($nasabahIds as $uid) {
            $row = [
                'tipe' => $tipe,
                'judul' => $judul,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasUserId) {
                $row['user_id'] = $uid;
            }
            if ($hasIsi) {
                $row['isi'] = $isi;
            }
            if ($hasData) {
                $row['data'] = json_encode($data, JSON_UNESCAPED_UNICODE);
            }
            if ($hasIdPengguna) {
                $row['id_pengguna'] = $uid;
            }
            if ($hasPesan) {
                $row['pesan'] = $isi;
            }
            if ($hasStatusNotif) {
                $row['status_notifikasi'] = 'belum_dibaca';
            }

            $rows[] = $row;
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('notifikasi')->insert($chunk);
        }
    }
}
