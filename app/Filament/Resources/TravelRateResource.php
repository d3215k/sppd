<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TravelRateResource\Pages\ManageTravelRates;
use App\Models\TravelRate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TravelRateResource extends Resource
{
    protected static ?string $model = TravelRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Data Referensi';

    protected static ?string $navigationLabel = 'Tarif & Jarak Wilayah';

    protected static ?string $modelLabel = 'Tarif Wilayah';

    protected static ?string $pluralModelLabel = 'Tarif & Jarak Wilayah';

    protected static ?int $navigationSort = 25;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Matriks Jarak, Uang Harian & Max BBM')
                    ->description('Standar uang harian otomatis mengikuti tier jarak dari Kabupaten Sukabumi (Dalam Kab. Rp100rb, 4-30 KM Rp200rb, 31-100 KM Rp275rb, 101-149 KM Rp350rb, >=150 KM Rp430rb).')
                    ->schema([
                        TextInput::make('origin_region')
                            ->label('Daerah Asal')
                            ->default('Kabupaten Sukabumi')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('destination_region')
                            ->label('Kabupaten / Kota Tujuan')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(120)
                            ->placeholder('Kota Bandung'),
                        TextInput::make('distance_km')
                            ->label('Jarak (KM)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->suffix('KM')
                            ->live(onBlur: true)
                            ->afterStateUpdated(static function (?string $state, Set $set): void {
                                if ($state === null || $state === '') {
                                    return;
                                }

                                $km = max(0, (int) $state);
                                $set('daily_rate', TravelRate::dailyRateForDistance($km, $km === 0));
                            }),
                        TextInput::make('daily_rate')
                            ->label('Tarif Uang Harian / Hari')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required()
                            ->placeholder('350000'),
                        TextInput::make('max_fuel_liters')
                            ->label('Plafon Max BBM (Liter)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->suffix('Liter'),
                        TextInput::make('notes')
                            ->label('Keterangan (Opsional)')
                            ->maxLength(255)
                            ->placeholder('Luar daerah Jawa Barat / Dalam Kabupaten'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('destination_region')
                    ->label('Kabupaten / Kota Tujuan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('distance_km')
                    ->label('Jarak')
                    ->formatStateUsing(static fn (int $state): string => $state > 0 ? $state.' KM' : 'Dalam Daerah')
                    ->sortable(),
                TextColumn::make('daily_rate')
                    ->label('Uang Harian / Hari')
                    ->formatStateUsing(static fn (int $state): string => 'Rp'.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('max_fuel_liters')
                    ->label('Max BBM')
                    ->formatStateUsing(static fn (int $state): string => $state > 0 ? $state.' Liter' : '-')
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->limit(35),
            ])
            ->defaultSort('distance_km')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTravelRates::route('/'),
        ];
    }
}
