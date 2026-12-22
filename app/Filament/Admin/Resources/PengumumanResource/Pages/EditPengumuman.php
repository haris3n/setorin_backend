<?php

namespace App\Filament\Admin\Resources\PengumumanResource\Pages;

use App\Filament\Admin\Resources\PengumumanResource;
use App\Services\AdminSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditPengumuman extends EditRecord
{
    protected static string $resource = PengumumanResource::class;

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
            deskripsi: "Memperbarui pengumuman: {$this->record->judul}",
            modul: 'pengumuman',
            dataId: $this->record->id
        );

        if ($this->oldStatus !== 'published' && $this->record->status === 'published') {
            AdminSyncService::notifyActiveNasabah(
                tipe: 'pengumuman',
                judul: 'Pengumuman: ' . $this->record->judul,
                isi: strip_tags((string) $this->record->isi),
                data: ['pengumuman_id' => $this->record->id]
            );
        }
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
