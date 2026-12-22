<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\HargaSampahResource\Pages;
use App\Models\JenisSampah;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HargaSampahResource extends Resource
{
    protected static ?string $model = JenisSampah::class;
    protected static ?string $pluralModelLabel = 'Harga Sampah';
    protected static ?string $modelLabel = 'Jenis & Harga Sampah';
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'Harga Sampah';
    protected static ?string $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Katalog & Harga Sampah Rumah Hijau')->schema([
                Forms\Components\TextInput::make('nama')
                    ->required()
                    ->label('Jenis Sampah')
                    ->maxLength(255),
                Forms\Components\Select::make('kategori')
                    ->options([
                        'Plastik' => 'Plastik',
                        'Kertas' => 'Kertas',
                        'Logam' => 'Logam',
                        'Minyak Jelantah' => 'Minyak Jelantah',
                        'Kaca' => 'Kaca',
                    ])
                    ->searchable()
                    ->required()
                    ->label('Kategori')
                    ->native(false),
                Forms\Components\Select::make('satuan')
                    ->options(['kg' => 'Kilogram (kg)', 'liter' => 'Liter'])
                    ->default('kg')
                    ->required()
                    ->label('Satuan')
                    ->native(false),
                Forms\Components\Toggle::make('aktif')
                    ->label('Aktif untuk Setoran')
                    ->default(true)
                    ->inline(false),
                Forms\Components\TextInput::make('harga_beli')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required()
                    ->live()
                    ->label('Harga Beli Nasabah'),
                Forms\Components\TextInput::make('harga_jual')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->nullable()
                    ->live()
                    ->label('Harga Jual ke Pengepul')
                    ->helperText(function (Forms\Get $get): string {
                        $beli = (int) ($get('harga_beli') ?? 0);
                        $jual = $get('harga_jual');
                        if ($jual !== null && $jual !== '' && (int) $jual < $beli) {
                            return 'Peringatan: harga jual lebih rendah dari harga beli nasabah.';
                        }

                        return 'Opsional. Digunakan untuk estimasi rekap pengepul.';
                    }),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('kategori')
            ->columns([
                Tables\Columns\TextColumn::make('nama')->searchable()->sortable()->label('Jenis Sampah'),
                Tables\Columns\TextColumn::make('kategori')->badge()->sortable()->label('Kategori'),
                Tables\Columns\TextColumn::make('satuan')->label('Satuan'),
                Tables\Columns\TextColumn::make('harga_beli')->money('IDR')->label('Harga Beli')->sortable(),
                Tables\Columns\TextColumn::make('harga_jual')->money('IDR')->label('Harga Jual')->placeholder('-')->sortable(),
                Tables\Columns\IconColumn::make('aktif')->boolean()->label('Aktif'),
                Tables\Columns\TextColumn::make('updated_at')->dateTime('d M Y H:i')->label('Diperbarui')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('aktif')->label('Status Aktif'),
                Tables\Filters\SelectFilter::make('kategori')->options([
                    'Plastik' => 'Plastik',
                    'Kertas' => 'Kertas',
                    'Logam' => 'Logam',
                    'Minyak Jelantah' => 'Minyak Jelantah',
                    'Kaca' => 'Kaca',
                ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListHargaSampahs::route('/'),
            'create' => Pages\CreateHargaSampah::route('/create'),
            'edit'   => Pages\EditHargaSampah::route('/{record}/edit'),
        ];
    }
}
