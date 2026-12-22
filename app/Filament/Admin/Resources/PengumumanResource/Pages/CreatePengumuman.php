<?php

namespace App\Filament\Admin\Resources\PengumumanResource\Pages;

use App\Filament\Admin\Resources\PengumumanResource;
use App\Services\AdminSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePengumuman extends CreateRecord
{
    protected static string $resource = PengumumanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id_pengguna'] = Auth::id();

        return $data;
    }

    protected function afterCreate(): void
    {
        AdminSyncService::logActivity(
            adminId: Auth::id(),
            jenis: 'create',
            deskripsi: "Membuat pengumuman: {$this->record->judul}",
            modul: 'pengumuman',
            dataId: $this->record->id
        );

        if ($this->record->status === 'published') {
            AdminSyncService::notifyActiveNasabah(
                tipe: 'pengumuman',
                judul: 'Pengumuman: ' . $this->record->judul,
                isi: strip_tags((string) $this->record->isi),
                data: ['pengumuman_id' => $this->record->id]
            );
        }
    }
}
