<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\SchoolSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSchoolSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan SPPD';

    protected static ?string $title = 'Pengaturan Sekolah & SPPD';

    protected static ?int $navigationSort = 100;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SchoolSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Pengaturan')
                    ->tabs([
                        Tab::make('Kop Surat & Identitas')
                            ->schema([
                                Section::make('Kop Surat (Gambar)')
                                    ->description('Upload gambar kop surat sekolah. Kop utama dipakai pada semua dokumen; kop landscape opsional khusus halaman 2 (SPD).')
                                    ->schema([
                                        FileUpload::make('kop_surat_image')
                                            ->label('Gambar Kop Surat Utama')
                                            ->image()
                                            ->disk('public')
                                            ->directory('sppd/branding')
                                            ->visibility('public')
                                            ->imagePreviewHeight('140')
                                            ->helperText('Format PNG/JPG resolusi tinggi (lebar disarankan ≥ 1600px).'),
                                        FileUpload::make('kop_surat_landscape_image')
                                            ->label('Gambar Kop Surat SPD Landscape (Opsional)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('sppd/branding')
                                            ->visibility('public')
                                            ->imagePreviewHeight('120')
                                            ->helperText('Jika dikosongkan, halaman 2 (SPD) otomatis menggunakan Kop Surat Utama.'),
                                    ])
                                    ->columns(2),

                                Section::make('Identitas Instansi / Sekolah')
                                    ->schema([
                                        TextInput::make('school_name')
                                            ->label('Nama Sekolah')
                                            ->required()
                                            ->maxLength(150)
                                            ->placeholder('SMK Negeri 1 Cibadak'),
                                        TextInput::make('school_full_name')
                                            ->label('Nama Lengkap (Pembuka Surat Perintah)')
                                            ->required()
                                            ->maxLength(200)
                                            ->placeholder('Sekolah Menengah Kejuruan Negeri 1 Cibadak'),
                                        TextInput::make('school_short_name')
                                            ->label('Nama Singkat (Visum SPD Blok I)')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('SMKN 1 Cibadak'),
                                        TextInput::make('school_code')
                                            ->label('Kode Instansi (Penomoran Surat)')
                                            ->required()
                                            ->maxLength(50)
                                            ->placeholder('SMKN1CIBADAK')
                                            ->helperText('Hasil nomor surat: {Nomor}/{Kode Klasifikasi}/{Kode Instansi}'),
                                        TextInput::make('district')
                                            ->label('Kecamatan / Tempat Dikeluarkan')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('Cibadak'),
                                        TextInput::make('regency')
                                            ->label('Kabupaten / Kota Lengkap')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('Kabupaten Sukabumi'),
                                        TextInput::make('city_label')
                                            ->label('Label Kota Titimangsa (Hal 3 & 6)')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('Sukabumi'),
                                        TextInput::make('province')
                                            ->label('Provinsi')
                                            ->required()
                                            ->maxLength(100)
                                            ->placeholder('Provinsi Jawa Barat'),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Pejabat & Tanda Tangan')
                            ->schema([
                                Section::make('Kepala Sekolah / PA / KPA')
                                    ->description('Pilih dari data Pegawai untuk mengisi otomatis, atau sesuaikan manual bila diperlukan.')
                                    ->schema([
                                        Select::make('principal_employee_id')
                                            ->label('Referensi Pegawai (Kepala Sekolah)')
                                            ->options(fn (): array => Employee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (?int $state, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $employee = Employee::query()->find($state);

                                                if (! $employee) {
                                                    return;
                                                }

                                                $set('principal_name', $employee->name);
                                                $set('principal_rank', $employee->rank);
                                                $set('principal_nip', $employee->nip);
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('principal_title')
                                            ->label('Label Jabatan Singkat (Hal 1 & 2)')
                                            ->required()
                                            ->placeholder('Kepala Sekolah'),
                                        TextInput::make('principal_full_title')
                                            ->label('Label Jabatan Lengkap (Hal 4 & 5)')
                                            ->required()
                                            ->placeholder('Kepala SMK Negeri 1 Cibadak'),
                                        TextInput::make('pa_kpa_title')
                                            ->label('Label PA / KPA (Baris 1 SPD)')
                                            ->required()
                                            ->placeholder('Kepala SMK Negeri 1 Cibadak'),
                                        TextInput::make('principal_name')
                                            ->label('Nama Kepala Sekolah')
                                            ->maxLength(150),
                                        TextInput::make('principal_rank')
                                            ->label('Pangkat Kepala Sekolah')
                                            ->maxLength(100)
                                            ->placeholder('Pembina Utama Muda'),
                                        TextInput::make('principal_nip')
                                            ->label('NIP Kepala Sekolah')
                                            ->maxLength(50),
                                        Grid::make(2)
                                            ->schema([
                                                FileUpload::make('principal_signature_image')
                                                    ->label('Gambar TTD Kepala Sekolah (Opsional, PNG Transparan)')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('sppd/signatures')
                                                    ->visibility('public')
                                                    ->imagePreviewHeight('90'),
                                                FileUpload::make('school_stamp_image')
                                                    ->label('Gambar Stempel Sekolah (Opsional, PNG Transparan)')
                                                    ->image()
                                                    ->disk('public')
                                                    ->directory('sppd/signatures')
                                                    ->visibility('public')
                                                    ->imagePreviewHeight('90'),
                                            ])
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),

                                Section::make('Bendahara')
                                    ->schema([
                                        Select::make('treasurer_employee_id')
                                            ->label('Referensi Pegawai (Bendahara)')
                                            ->options(fn (): array => Employee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (?int $state, Set $set): void {
                                                if (! $state) {
                                                    return;
                                                }

                                                $employee = Employee::query()->find($state);

                                                if (! $employee) {
                                                    return;
                                                }

                                                $set('treasurer_name', $employee->name);
                                                $set('treasurer_nip', $employee->nip);
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('treasurer_title')
                                            ->label('Jabatan Bendahara')
                                            ->required()
                                            ->placeholder('Bendahara Pengeluaran Pembantu'),
                                        TextInput::make('treasurer_name')
                                            ->label('Nama Bendahara')
                                            ->maxLength(150),
                                        TextInput::make('treasurer_nip')
                                            ->label('NIP Bendahara')
                                            ->maxLength(50),
                                        FileUpload::make('treasurer_signature_image')
                                            ->label('Gambar TTD Bendahara (Opsional, PNG Transparan)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('sppd/signatures')
                                            ->visibility('public')
                                            ->imagePreviewHeight('90'),
                                    ])
                                    ->columns(2),
                            ]),

                        Tab::make('Default SPPD & Cetak')
                            ->schema([
                                Section::make('Nilai Bawaan Formulir SPPD')
                                    ->schema([
                                        TextInput::make('default_academic_year')
                                            ->label('Tahun Pelajaran Default')
                                            ->placeholder('2026/2027')
                                            ->maxLength(30),
                                        TextInput::make('default_classification_code')
                                            ->label('Kode Klasifikasi Default')
                                            ->placeholder('HM.02.07')
                                            ->maxLength(50),
                                        TextInput::make('default_transport_mode')
                                            ->label('Alat Angkutan Default')
                                            ->required()
                                            ->placeholder('Kendaraan Umum/Pribadi')
                                            ->maxLength(100),
                                        TextInput::make('default_budget_agency')
                                            ->label('Instansi Pembebanan Default (Opsional)')
                                            ->maxLength(150),
                                        TextInput::make('default_budget_account')
                                            ->label('Akun / MAK Default (Opsional)')
                                            ->maxLength(100),
                                    ])
                                    ->columns(2),

                                Section::make('Preferensi Cetak Dokumen')
                                    ->schema([
                                        Select::make('default_paper_size')
                                            ->label('Ukuran Kertas Default')
                                            ->options([
                                                'f4' => 'F4 / Folio (215 × 330 mm)',
                                                'a4' => 'A4 (210 × 297 mm)',
                                            ])
                                            ->required(),
                                        TextInput::make('payment_list_min_rows')
                                            ->label('Jumlah Minimal Baris Daftar Pembayaran (Hal 6)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(30)
                                            ->required(),
                                        Toggle::make('show_digital_signature')
                                            ->label('Tampilkan TTD & Stempel Digital Secara Default Saat Cetak')
                                            ->helperText('Jika dimatikan, area tanda tangan dibiarkan kosong untuk tanda tangan basah (tetap bisa diubah di halaman pratinjau cetak).')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan Pengaturan')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        SchoolSetting::current()->update($state);

        Notification::make()
            ->title('Pengaturan SPPD berhasil disimpan')
            ->success()
            ->send();
    }
}
