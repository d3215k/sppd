<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClassificationCodeResource\Pages\ManageClassificationCodes;
use App\Models\ClassificationCode;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ClassificationCodeResource extends Resource
{
    protected static ?string $model = ClassificationCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Data Referensi';

    protected static ?string $navigationLabel = 'Kode Klasifikasi';

    protected static ?string $modelLabel = 'Kode Klasifikasi';

    protected static ?string $pluralModelLabel = 'Kode Klasifikasi Surat';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Klasifikasi')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50)
                    ->placeholder('HM.02.07'),
                TextInput::make('name')
                    ->label('Nama Klasifikasi')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Hubungan Masyarakat / PKL'),
                Textarea::make('description')
                    ->label('Keterangan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('name')
                    ->label('Nama Klasifikasi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(50)
                    ->placeholder('-'),
            ])
            ->defaultSort('code')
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
            'index' => ManageClassificationCodes::route('/'),
        ];
    }
}
