<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DestinationResource\Pages\CreateDestination;
use App\Filament\Resources\DestinationResource\Pages\EditDestination;
use App\Filament\Resources\DestinationResource\Pages\ListDestinations;
use App\Models\Destination;
use App\Models\TravelRate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DestinationResource extends Resource
{
    protected static ?string $model = Destination::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Data Referensi';

    protected static ?string $navigationLabel = 'Instansi / Tujuan';

    protected static ?string $modelLabel = 'Instansi Tujuan';

    protected static ?string $pluralModelLabel = 'Data Instansi / Tujuan';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Instansi / Lokasi Tujuan')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Perusahaan / Instansi')
                            ->required()
                            ->maxLength(200)
                            ->placeholder('PT Pramana Pangan Utama')
                            ->columnSpanFull(),
                        Textarea::make('address')
                            ->label('Alamat Lengkap')
                            ->rows(2)
                            ->placeholder('Jl Agatis Lingkar Kampus IPB Dramaga Bogor (Kampus Darmaga)')
                            ->columnSpanFull(),
                        Select::make('travel_rate_id')
                            ->label('Tarif Wilayah (Auto Uang Harian & Max BBM)')
                            ->options(fn (): array => TravelRate::query()
                                ->orderBy('distance_km')
                                ->get()
                                ->mapWithKeys(static fn (TravelRate $rate): array => [
                                    $rate->id => $rate->formattedOptionLabel(),
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(static function (?int $state, Set $set): void {
                                if (! $state) {
                                    return;
                                }

                                $rate = TravelRate::query()->find($state);

                                if (! $rate) {
                                    return;
                                }

                                $set('regency', $rate->destination_region);
                                $set('default_daily_rate', $rate->daily_rate);
                            })
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->label('Kota Singkat (SPD Baris 6b)')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Bogor'),
                        TextInput::make('regency')
                            ->label('Kabupaten / Kota Lengkap (Rincian & Kwitansi)')
                            ->maxLength(100)
                            ->placeholder('Kabupaten Bogor'),
                        TextInput::make('default_daily_rate')
                            ->label('Tarif Uang Harian Default (Opsional)')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->placeholder('350000'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Instansi / Perusahaan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('city')
                    ->label('Kota')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('regency')
                    ->label('Kabupaten / Kota')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('default_daily_rate')
                    ->label('Tarif Default')
                    ->formatStateUsing(static fn (?int $state): string => $state ? 'Rp'.number_format($state, 0, ',', '.') : '-')
                    ->sortable(),
            ])
            ->defaultSort('name')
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
            'index' => ListDestinations::route('/'),
            'create' => CreateDestination::route('/create'),
            'edit' => EditDestination::route('/{record}/edit'),
        ];
    }
}
