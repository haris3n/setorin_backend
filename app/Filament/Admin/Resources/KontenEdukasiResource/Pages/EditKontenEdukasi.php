<?php

namespace App\Filament\Admin\Resources\KontenEdukasiResource\Pages;

use App\Filament\Admin\Resources\KontenEdukasiResource;
use App\Services\AdminSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditKontenEdukasi extends EditRecord
{
    protected static string $resource = KontenEdukasiResource::class;

    private ?string $oldStatus = null;

    protected function beforeSave(): void
    {
        $this->oldStatus = $this->record->status;
    }

    protected function afterSave(): void
    {
        AdminSyncService::logActivity(
            adminId: Auth::id(),
            jenis: 'update',
            deskripsi: "Memperbarui konten edukasi: {$this->record->judul}",
            modul: 'edukasi',
            dataId: $this->record->id
        );

        if ($this->oldStatus !== 'published' && $this->record->status === 'published') {
            AdminSyncService::notifyActiveNasabah(
                tipe: 'edukasi',
                judul: 'Artikel Edukasi Baru',
                isi: $this->record->judul,
                data: ['edukasi_id' => $this->record->id]
            );
        }
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
