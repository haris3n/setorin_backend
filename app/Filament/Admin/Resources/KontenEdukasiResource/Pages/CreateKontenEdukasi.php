<?php
namespace App\Filament\Admin\Resources\KontenEdukasiResource\Pages;
use App\Filament\Admin\Resources\KontenEdukasiResource;
use Filament\Resources\Pages\CreateRecord;
class CreateKontenEdukasi extends CreateRecord
{
    protected static string $resource = KontenEdukasiResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id_pengguna'] = auth('web')->id();

        return $data;
    }
}

