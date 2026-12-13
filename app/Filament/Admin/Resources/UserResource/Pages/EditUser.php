<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['id_bank_sampah'] = $this->record->nasabah?->id_bank_sampah
            ?? $this->record->petugas?->id_bank_sampah;

        return $data;
    }

    protected function afterSave(): void
    {
        UserResource::syncProfile(
            $this->record,
            isset($this->data['id_bank_sampah']) ? (int) $this->data['id_bank_sampah'] : null
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
