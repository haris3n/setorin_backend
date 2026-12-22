<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use App\Services\AdminSyncService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['id_bank_sampah'] = $this->record->nasabah?->id_bank_sampah
            ?? $this->record->petugas?->id_bank_sampah;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['status_akun'])) {
            $data['aktif'] = $data['status_akun'] === 'aktif';
        }
        if (! empty($data['no_telepon'])) {
            $data['no_hp'] = $data['no_telepon'];
        }

        return $data;
    }

    protected function afterSave(): void
    {
        UserResource::syncProfile(
            $this->record,
            isset($this->data['id_bank_sampah']) ? (int) $this->data['id_bank_sampah'] : null
        );

        AdminSyncService::logActivity(
            adminId: Auth::id(),
            jenis: 'update',
            deskripsi: "Memperbarui akun {$this->record->role}: {$this->record->nama} ({$this->record->status_akun})",
            modul: 'user',
            dataId: $this->record->id
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
