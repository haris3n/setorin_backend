<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TransaksiPenyetoranResource;
use App\Models\Setoran;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TransaksiTerbaru extends TableWidget
{
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Transaksi Setoran Terbaru')
            ->description('Pembaruan otomatis dari Portal Petugas Rumah Hijau')
            ->query(
                Setoran::query()
                    ->with(['nasabah', 'detail'])
                    ->latest('id')
                    ->limit(5)
            )
            ->paginated(false)
            ->poll('30s')
            ->headerActions([
                Tables\Actions\Action::make('semua')
                    ->label('Lihat semua →')
                    ->link()
                    ->color('primary')
                    ->url(fn () => TransaksiPenyetoranResource::getUrl()),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('kode')
                    ->label('KODE')
                    ->color('gray'),

                Tables\Columns\TextColumn::make('nasabah.nama')
                    ->label('NASABAH')
                    ->weight('medium'),

                Tables\Columns\TextColumn::make('kategori')
                    ->label('JENIS SAMPEL')
                    ->state(fn ($record) => $record->detail->pluck('nama_jenis')->take(2)->join(', ') ?: '-'),

                Tables\Columns\TextColumn::make('total_kg')
                    ->label('BERAT')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, ',', '.') . ' kg'),

                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('NILAI TUKAR')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((int) $state, 0, ',', '.')),

                Tables\Columns\TextColumn::make('status')
                    ->label('STATUS')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SELESAI' => 'success',
                        'MENUNGGU_VERIFIKASI' => 'warning',
                        'DIBATALKAN' => 'danger',
                        default => 'gray',
                    }),
            ]);
    }
}
