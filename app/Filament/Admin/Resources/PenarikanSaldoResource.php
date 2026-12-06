<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PenarikanSaldoResource\Pages;
use App\Models\PenarikanSaldo;
use App\Services\PenarikanSaldoService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PenarikanSaldoResource extends Resource
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = PenarikanSaldo::class;

    protected static ?string $pluralModelLabel = 'Penarikan Saldo';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pengguna.nama')->label('Nasabah')->searchable(),
                Tables\Columns\TextColumn::make('pengguna.no_telepon')->label('No. HP'),
                Tables\Columns\TextColumn::make('jumlah_tarik')->money('IDR')->label('Jumlah')->sortable(),
                Tables\Columns\TextColumn::make('metode_bayar')->label('Metode'),
                Tables\Columns\TextColumn::make('no_rekening')->label('No. Rekening'),
                Tables\Columns\TextColumn::make('alasan_penolakan')->label('Alasan Penolakan')->wrap(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('tgl_penarikan')->dateTime('d M Y H:i')->label('Tanggal'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['pending' => 'Pending', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak']),
            ])
            ->defaultSort('tgl_penarikan', 'desc')
            ->actions([
                Tables\Actions\Action::make('setujui')->label('Setujui')
                    ->color('success')->icon('heroicon-o-check-circle')->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->action(fn ($record) => app(PenarikanSaldoService::class)->setujui((int) $record->getKey())),
                Tables\Actions\Action::make('tolak')->label('Tolak')
                    ->color('danger')->icon('heroicon-o-x-circle')->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->form([
                        Forms\Components\Textarea::make('alasan')
                            ->label('Alasan penolakan')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(fn ($record, array $data) => app(PenarikanSaldoService::class)
                        ->tolak((int) $record->getKey(), $data['alasan'])),
                Tables\Actions\Action::make('struk_58mm')
                    ->label('Struk 58mm')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (PenarikanSaldo $record): bool => $record->status === 'disetujui')
                    ->url(fn (PenarikanSaldo $record): string => route('admin.receipts.withdrawal.thermal', [
                        'withdrawal' => $record,
                        'width' => 58,
                    ]))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('struk_80mm')
                    ->label('Struk 80mm')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (PenarikanSaldo $record): bool => $record->status === 'disetujui')
                    ->url(fn (PenarikanSaldo $record): string => route('admin.receipts.withdrawal.thermal', [
                        'withdrawal' => $record,
                        'width' => 80,
                    ]))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('nota_pdf')
                    ->label('Nota Besar (PDF)')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn (PenarikanSaldo $record): bool => $record->status === 'disetujui')
                    ->url(fn (PenarikanSaldo $record): string => route('admin.receipts.withdrawal.pdf', [
                        'withdrawal' => $record,
                    ]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPenarikanSaldos::route('/')];
    }
}
