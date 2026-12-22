<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TransaksiPenyetoranResource\Pages;
use App\Models\Setoran;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TransaksiPenyetoranResource extends Resource
{
    protected static ?string $model = Setoran::class;

    protected static ?string $pluralModelLabel = 'Transaksi Setoran';

    protected static ?string $modelLabel = 'Setoran';

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationLabel = 'Transaksi';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Detail Setoran')->schema([
                Forms\Components\TextInput::make('kode')
                    ->label('Kode Setoran')
                    ->disabled(),
                Forms\Components\TextInput::make('status')
                    ->label('Status')
                    ->disabled(),
                Forms\Components\Placeholder::make('nasabah_nama')
                    ->label('Nasabah')
                    ->content(fn ($record) => $record?->nasabah?->nama ?? '-'),
                Forms\Components\Placeholder::make('petugas_nama')
                    ->label('Petugas')
                    ->content(fn ($record) => $record?->petugas?->nama ?? '-'),
                Forms\Components\TextInput::make('total_kg')
                    ->label('Total Berat (kg)')
                    ->suffix('kg')
                    ->disabled(),
                Forms\Components\TextInput::make('total_liter')
                    ->label('Total Volume (liter)')
                    ->suffix('liter')
                    ->disabled(),
                Forms\Components\TextInput::make('total_nilai')
                    ->label('Total Nilai (Rp)')
                    ->prefix('Rp')
                    ->disabled(),
                Forms\Components\DateTimePicker::make('diverifikasi_at')
                    ->label('Waktu Verifikasi')
                    ->disabled(),
                Forms\Components\Textarea::make('alasan_batal')
                    ->label('Alasan Pembatalan')
                    ->columnSpanFull()
                    ->visible(fn ($record) => filled($record?->alasan_batal))
                    ->disabled(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode')->label('Kode')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('nasabah.nama')->label('Nasabah')->searchable(),
                Tables\Columns\TextColumn::make('petugas.nama')->label('Petugas')->searchable(),
                Tables\Columns\TextColumn::make('total_kg')
                    ->label('Berat')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, ',', '.') . ' kg'),
                Tables\Columns\TextColumn::make('total_nilai')
                    ->label('Nilai')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'MENUNGGU_VERIFIKASI' => 'warning',
                        'SELESAI' => 'success',
                        'DIBATALKAN' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y H:i')->label('Dicatat')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
                        'SELESAI' => 'Selesai',
                        'DIBATALKAN' => 'Dibatalkan',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('persetujuan_tukar_saldo')
                    ->label('Persetujuan Tukar Saldo')
                    ->icon('heroicon-o-banknotes')
                    ->url(PenarikanSaldoResource::getUrl()),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransaksiPenyetorans::route('/'),
        ];
    }
}
