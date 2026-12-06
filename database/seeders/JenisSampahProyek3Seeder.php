<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisSampahProyek3Seeder extends Seeder
{
    /**
     * Data awal jenis sampah Rumah Hijau untuk tabel `jenis_sampah` (Proyek 3).
     */
    public function run(): void
    {
        $items = [
            ['nama' => 'Botol Plastik PET', 'kategori' => 'Plastik', 'satuan' => 'kg', 'harga_beli' => 1800, 'harga_jual' => 2200],
            ['nama' => 'Gelas Plastik PP', 'kategori' => 'Plastik', 'satuan' => 'kg', 'harga_beli' => 1500, 'harga_jual' => 1900],
            ['nama' => 'Kardus / Karton', 'kategori' => 'Kertas', 'satuan' => 'kg', 'harga_beli' => 1200, 'harga_jual' => 1500],
            ['nama' => 'Kertas HVS / Buku', 'kategori' => 'Kertas', 'satuan' => 'kg', 'harga_beli' => 1400, 'harga_jual' => 1700],
            ['nama' => 'Kaleng Aluminium', 'kategori' => 'Logam', 'satuan' => 'kg', 'harga_beli' => 10000, 'harga_jual' => 12000],
            ['nama' => 'Besi Tua', 'kategori' => 'Logam', 'satuan' => 'kg', 'harga_beli' => 3500, 'harga_jual' => 4200],
            ['nama' => 'Minyak Jelantah', 'kategori' => 'Minyak', 'satuan' => 'liter', 'harga_beli' => 4000, 'harga_jual' => 5000],
        ];

        foreach ($items as $item) {
            $exists = DB::table('jenis_sampah')->where('nama', $item['nama'])->exists();
            if (! $exists) {
                DB::table('jenis_sampah')->insert($item + [
                    'aktif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
