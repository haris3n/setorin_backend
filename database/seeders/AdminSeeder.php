<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Jalankan seed database untuk akun Admin.
     */
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        // Membuat atau memperbarui akun admin utama di tabel `users` (Proyek 3)
        $admin = User::updateOrCreate(
            ['email' => 'admin@setorin.com'],
            [
                'nama'        => 'Admin Setor.in',
                'no_telepon'  => '081234567890',
                'no_hp'       => '081234567890',
                'password'    => Hash::make('admin123'),
                'role'        => 'admin',
                'status_akun' => 'aktif',
                'aktif'       => true,
            ]
        );

        // Menugaskan role menggunakan Spatie Permission (guard 'web')
        $admin->assignRole('admin');

        // Memastikan record saldo_nasabah tersedia untuk admin jika belum ada
        DB::table('saldo_nasabah')->updateOrInsert(
            ['user_id' => $admin->id],
            ['tersedia' => 0, 'ditahan' => 0, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
