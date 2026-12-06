<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Proyek3CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection('proyek3');
        $db->transaction(function () use ($db) {
            foreach (['admin', 'petugas', 'nasabah'] as $role) {
                $db->table('roles')->insertOrIgnore(['name' => $role, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ([
                ['Emberan', 'Plastik', 'kg', 1600], ['Kaleng', 'Logam', 'kg', 1600],
                ['Jerigen', 'Plastik', 'kg', 1600], ['Duplex', 'Kertas', 'kg', 400],
                ['Le Mineral', 'Plastik', 'kg', 800], ['Kardus', 'Kertas', 'kg', 1300],
                ['Kertas HVS', 'Kertas', 'kg', 1200], ['Buku', 'Kertas', 'kg', 800],
                ['Botol Bersih', 'Plastik', 'kg', 3200], ['Tutup Botol', 'Plastik', 'kg', 2000],
                ['Ringe Gelas Plastik', 'Plastik', 'kg', 1600],
                ['Minyak Jelantah Bersih', 'Minyak Jelantah', 'kg', 4000],
                ['Minyak Jelantah Endapan', 'Minyak Jelantah', 'kg', 1500], ['Kaca', 'Kaca', 'kg', 240],
            ] as [$nama, $kategori, $satuan, $harga]) {
                // Re-running bootstrap must not overwrite later admin price changes.
                $db->table('jenis_sampah')->insertOrIgnore([
                    'nama' => $nama, 'kategori' => $kategori, 'satuan' => $satuan,
                    'harga_beli' => $harga, 'harga_jual' => [
                        'Emberan'=>2000,'Kaleng'=>2000,'Jerigen'=>2000,'Duplex'=>500,
                        'Le Mineral'=>1000,'Kardus'=>1700,'Kertas HVS'=>1500,'Buku'=>1000,
                        'Botol Bersih'=>4000,'Tutup Botol'=>2500,'Ringe Gelas Plastik'=>2000,
                        'Minyak Jelantah Bersih'=>6000,'Minyak Jelantah Endapan'=>2500,
                        'Kaca'=>300,
                    ][$nama] ?? null, 'aktif' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}
