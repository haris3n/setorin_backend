<?php

namespace App\Filament\Admin\Resources\HargaSampahResource\Pages;

use App\Filament\Admin\Resources\HargaSampahResource;
use App\Services\AdminSyncService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditHargaSampah extends EditRecord
{
    protected static string $resource = HargaSampahResource::class;

    private ?int $oldBuy = null;
    private ?int $oldSell = null;

    protected function beforeSave(): void
    {
        $this->oldBuy = (int) $this->record->harga_beli;
        $this->oldSell = $this->record->harga_jual !== null ? (int) $this->record->harga_jual : null;
    }

    protected function afterSave(): void
    {
        AdminSyncService::logPriceChange(
            adminId: Auth::id(),
            record: $this->record,
            oldBuy: $this->oldBuy,
            oldSell: $this->oldSell,
            isCreate: false
        );
    }
}
