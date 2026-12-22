<?php

namespace App\Filament\Admin\Resources\KontenEdukasiResource\Pages;

use App\Filament\Admin\Resources\KontenEdukasiResource;
use App\Services\AdminSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateKontenEdukasi extends CreateRecord
{
    protected static string $resource = KontenEdukasiResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id_pengguna'] = auth('web')->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        AdminSyncService::logActivity(
            adminId: Auth::id(),
            jenis: 'create',
            deskripsi: "Membuat konten edukasi: {$this->record->judul}",
            modul: 'edukasi',
            dataId: $this->record->id
        );

        if ($this->record->status === 'published') {
            AdminSyncService::notifyActiveNasabah(
                tipe: 'edukasi',
                judul: 'Artikel Edukasi Baru',
                isi: $this->record->judul,
                data: ['edukasi_id' => $this->record->id]
            );
        }
    }
}
