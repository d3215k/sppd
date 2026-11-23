<?php

namespace App\Filament\Resources;

use App\Enums\EmploymentStatus;
use App\Filament\Resources\EmployeeResource\Pages\CreateEmployee;
use App\Filament\Resources\EmployeeResource\Pages\EditEmployee;
use App\Filament\Resources\EmployeeResource\Pages\ListEmployees;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Data Referensi';

    protected static ?string $navigationLabel = 'Pegawai';

    protected static ?string $modelLabel = 'Pegawai';

    protected static ?string $pluralModelLabel = 'Data Pegawai';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Pegawai')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap & Gelar')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Ani Rani, S.Pt., M.P'),
                        TextInput::make('nip')
                            ->label('NIP / NUPTK / NIPPPK')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->placeholder('198007142011012002'),
                        Select::make('employment_status')
                            ->label('Status Kepegawaian')
                            ->options(EmploymentStatus::class)
                            ->native(false)
                            ->placeholder('Pilih status'),
                        TextInput::make('rank')
                            ->label('Pangkat')
                            ->maxLength(100)
                            ->placeholder('Penata'),
                        TextInput::make('grade')
                            ->label('Golongan / Ruang')
                            ->maxLength(30)
                            ->placeholder('III/d'),
                        TextInput::make('position')
                            ->label('Jabatan')
                            ->maxLength(150)
                            ->placeholder('Guru Ahli Muda'),
                        TextInput::make('travel_cost_level')
                            ->label('Tingkat Biaya Perjalanan Dinas (Opsional)')
                            ->maxLength(50)
                            ->placeholder('Tingkat C'),
                        FileUpload::make('signature_image')
                            ->label('Gambar Tanda Tangan Digital (Opsional)')
                            ->image()
                            ->disk('public')
                            ->directory('sppd/signatures')
                            ->visibility('public')
                            ->imagePreviewHeight('80')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Pegawai Aktif')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('nip')
                    ->label('NIP / NUPTK')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('employment_status')
                    ->label('Status')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('rank_grade')
                    ->label('Pangkat / Gol.')
                    ->placeholder('-'),
                TextColumn::make('position')
                    ->label('Jabatan')
                    ->searchable()
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('employment_status')
                    ->label('Status Kepegawaian')
                    ->options(EmploymentStatus::class),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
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
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }
}
