<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PenarikanSaldoResource\Pages;
use App\Models\TukarSaldo;
use App\Services\PenarikanSaldoService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PenarikanSaldoResource extends Resource
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $model = TukarSaldo::class;

    protected static ?string $pluralModelLabel = 'Persetujuan Tukar Saldo';

    protected static ?string $modelLabel = 'Tukar Saldo';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode')->label('Kode')->searchable(),
                Tables\Columns\TextColumn::make('nasabah.nama')->label('Nasabah')->searchable(),
                Tables\Columns\TextColumn::make('nasabah.no_hp')->label('No. HP'),
                Tables\Columns\TextColumn::make('nominal')->money('IDR')->label('Nominal')->sortable(),
                Tables\Columns\TextColumn::make('nama_tujuan')->label('Tujuan'),
                Tables\Columns\TextColumn::make('nomor_tujuan')->label('No. Rekening / E-Wallet'),
                Tables\Columns\TextColumn::make('alasan_penolakan')->label('Alasan Penolakan')->wrap(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'MENUNGGU', 'DIPROSES' => 'warning',
                        'BERHASIL' => 'success',
                        'DITOLAK', 'GAGAL' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d M Y H:i')->label('Tanggal'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'MENUNGGU' => 'Menunggu',
                        'DIPROSES' => 'Diproses',
                        'BERHASIL' => 'Berhasil',
                        'DITOLAK' => 'Ditolak',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('setujui')->label('Setujui')
                    ->color('success')->icon('heroicon-o-check-circle')->requiresConfirmation()
                    ->visible(fn ($record) => in_array($record->status, ['MENUNGGU', 'DIPROSES'], true))
                    ->action(fn ($record) => app(PenarikanSaldoService::class)->setujui((int) $record->getKey())),
                Tables\Actions\Action::make('tolak')->label('Tolak')
                    ->color('danger')->icon('heroicon-o-x-circle')->requiresConfirmation()
                    ->visible(fn ($record) => in_array($record->status, ['MENUNGGU', 'DIPROSES'], true))
                    ->form([
                        Forms\Components\Textarea::make('alasan')
                            ->label('Alasan penolakan')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(fn ($record, array $data) => app(PenarikanSaldoService::class)
                        ->tolak((int) $record->getKey(), $data['alasan'])),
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
