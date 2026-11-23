<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BudgetAccountResource\Pages\ManageBudgetAccounts;
use App\Models\BudgetAccount;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BudgetAccountResource extends Resource
{
    protected static ?string $model = BudgetAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Data Referensi';

    protected static ?string $navigationLabel = 'Mata Anggaran';

    protected static ?string $modelLabel = 'Mata Anggaran';

    protected static ?string $pluralModelLabel = 'Mata Anggaran / MAK';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('agency')
                    ->label('Instansi Pembebanan')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('BLUD SMK Negeri 1 Cibadak'),
                TextInput::make('account_code')
                    ->label('Kode Akun / MAK')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('5.1.02.04.01.0001'),
                TextInput::make('name')
                    ->label('Uraian / Nama Rekening')
                    ->required()
                    ->maxLength(200)
                    ->placeholder('Belanja Perjalanan Dinas Biasa')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('agency')
                    ->label('Instansi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('account_code')
                    ->label('Kode Akun / MAK')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('name')
                    ->label('Uraian')
                    ->searchable(),
            ])
            ->defaultSort('account_code')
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
            'index' => ManageBudgetAccounts::route('/'),
        ];
    }
}
