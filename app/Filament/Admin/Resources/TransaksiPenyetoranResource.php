<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TransaksiPenyetoranResource\Exporters\TransaksiExporter;
use App\Filament\Admin\Resources\TransaksiPenyetoranResource\Pages;
use App\Models\TransaksiPenyetoran;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TransaksiPenyetoranResource extends Resource
{
    protected static ?string $model = TransaksiPenyetoran::class;

    protected static ?string $pluralModelLabel = 'Transaksi Penyetoran';

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationLabel = 'Transaksi';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Detail Transaksi Penyetoran')->schema([
                Forms\Components\TextInput::make('id')
                    ->label('ID Transaksi')
                    ->formatStateUsing(fn ($record) => $record ? sprintf('TRX-%s-%04d', $record->created_at?->format('Y') ?? now()->format('Y'), $record->id) : '-')
                    ->disabled(),
                Forms\Components\TextInput::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (?string $state) => ucfirst((string) $state))
                    ->disabled(),
                Forms\Components\Placeholder::make('nasabah_nama')
                    ->label('Nasabah')
                    ->content(fn ($record) => $record?->nasabah?->pengguna?->nama ?? '-'),
                Forms\Components\Placeholder::make('petugas_nama')
                    ->label('Petugas')
                    ->content(fn ($record) => $record?->petugas?->pengguna?->nama ?? '-'),
                Forms\Components\TextInput::make('total_berat_kg')
                    ->label('Total Berat (kg)')
                    ->suffix('kg')
                    ->disabled(),
                Forms\Components\DateTimePicker::make('tgl_setor')
                    ->label('Tanggal Setor')
                    ->disabled(),
                Forms\Components\Textarea::make('catatan')
                    ->label('Catatan')
                    ->columnSpanFull()
                    ->disabled(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('nasabah.pengguna.nama')->label('Nasabah')->searchable(),
                Tables\Columns\TextColumn::make('petugas.pengguna.nama')->label('Petugas'),
                Tables\Columns\TextColumn::make('total_berat_kg')->suffix(' kg')->label('Berat'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning', 'diproses' => 'info',
                        'selesai' => 'success', 'dibatalkan' => 'danger', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('tgl_setor')->dateTime('d M Y H:i')->label('Tanggal'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan']),
            ])
            ->defaultSort('tgl_setor', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('struk_58mm')
                    ->label('Struk 58mm')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (TransaksiPenyetoran $record): bool => $record->status === 'selesai')
                    ->url(fn (TransaksiPenyetoran $record): string => route('admin.receipts.deposit.thermal', [
                        'transaction' => $record,
                        'width' => 58,
                    ]))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('struk_80mm')
                    ->label('Struk 80mm')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (TransaksiPenyetoran $record): bool => $record->status === 'selesai')
                    ->url(fn (TransaksiPenyetoran $record): string => route('admin.receipts.deposit.thermal', [
                        'transaction' => $record,
                        'width' => 80,
                    ]))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('nota_pdf')
                    ->label('Nota Besar (PDF)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn (TransaksiPenyetoran $record): bool => $record->status === 'selesai')
                    ->url(fn (TransaksiPenyetoran $record): string => route('admin.receipts.deposit.pdf', [
                        'transaction' => $record,
                    ]))
                    ->openUrlInNewTab(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('persetujuan_tukar_saldo')
                    ->label('Persetujuan Tukar Saldo')
                    ->icon('heroicon-o-banknotes')
                    ->url(PenarikanSaldoResource::getUrl()),
                Tables\Actions\ExportAction::make()
                    ->exporter(TransaksiExporter::class)
                    ->label('Export Excel'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListTransaksiPenyetorans::route('/')];
    }
}
