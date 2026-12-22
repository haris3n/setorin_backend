<?php

namespace App\Filament\Admin\Resources\HargaSampahResource\Pages;

use App\Filament\Admin\Resources\HargaSampahResource;
use App\Services\AdminSyncService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateHargaSampah extends CreateRecord
{
    protected static string $resource = HargaSampahResource::class;

    protected function afterCreate(): void
    {
        AdminSyncService::logPriceChange(
            adminId: Auth::id(),
            record: $this->record,
            oldBuy: null,
            oldSell: null,
            isCreate: true
        );
    }
}
