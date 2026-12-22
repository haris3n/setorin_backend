<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use App\Services\AdminSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['aktif'] = ($data['status_akun'] ?? 'aktif') === 'aktif';
        if (! empty($data['no_telepon'])) {
            $data['no_hp'] = $data['no_telepon'];
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        UserResource::syncProfile(
            $this->record,
            isset($this->data['id_bank_sampah']) ? (int) $this->data['id_bank_sampah'] : null
        );

        AdminSyncService::logActivity(
            adminId: Auth::id(),
            jenis: 'create',
            deskripsi: "Membuat akun {$this->record->role}: {$this->record->nama} ({$this->record->email})",
            modul: 'user',
            dataId: $this->record->id
        );
    }
}
