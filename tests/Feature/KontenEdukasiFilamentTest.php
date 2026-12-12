<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\KontenEdukasiResource\Pages\CreateKontenEdukasi;
use App\Filament\Admin\Resources\KontenEdukasiResource\Pages\EditKontenEdukasi;
use App\Models\KontenEdukasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class KontenEdukasiFilamentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_education_content(): void
    {
        $admin = $this->createAdmin();

        Livewire::actingAs($admin, 'web')
            ->test(CreateKontenEdukasi::class)
            ->fillForm([
                'judul' => 'Mengolah Sampah Organik',
                'isi' => '<p>Gunakan komposter untuk mengolah sampah organik.</p>',
                'kategori' => 'sampah_organik',
                'tgl_publikasi' => '2026-12-12',
                'status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('konten_edukasi', [
            'id_pengguna' => $admin->id,
            'judul' => 'Mengolah Sampah Organik',
            'isi' => '<p>Gunakan komposter untuk mengolah sampah organik.</p>',
        ]);
    }

    public function test_admin_can_edit_education_content(): void
    {
        $admin = $this->createAdmin();
        $content = KontenEdukasi::create([
            'id_pengguna' => $admin->id,
            'judul' => 'Judul Lama',
            'isi' => 'Isi lama',
            'kategori' => 'lingkungan',
            'tgl_publikasi' => '2026-12-12',
            'status' => 'draft',
        ]);

        Livewire::actingAs($admin, 'web')
            ->test(EditKontenEdukasi::class, ['record' => $content->getRouteKey()])
            ->fillForm([
                'judul' => 'Judul Diperbarui',
                'isi' => 'Isi yang diperbarui',
                'kategori' => 'daur_ulang',
                'tgl_publikasi' => '2026-12-13',
                'status' => 'published',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('konten_edukasi', [
            'id' => $content->id,
            'judul' => 'Judul Diperbarui',
            'isi' => 'Isi yang diperbarui',
            'status' => 'published',
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'nama' => 'Admin',
            'email' => 'admin@example.test',
            'no_telepon' => '08123456789',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);
    }
}
