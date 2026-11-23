<?php

namespace App\Filament\Resources\TravelRateResource\Pages;

use App\Filament\Resources\TravelRateResource;
use App\Support\TravelRateExcelService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ManageTravelRates extends ManageRecords
{
    protected static string $resource = TravelRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label('Unduh Format SBU (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(static fn (): BinaryFileResponse => TravelRateExcelService::downloadTemplate()),
            Action::make('import_sbu')
                ->label('Import SBU (.xlsx)')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('success')
                ->modalHeading('Import Referensi SBU (Tarif & Jarak Wilayah)')
                ->modalDescription('Unggah file Excel (.xlsx, .csv, atau .ods) sesuai format. Wilayah yang sudah ada akan diperbarui otomatis.')
                ->form([
                    FileUpload::make('file')
                        ->label('File Excel SBU')
                        ->disk('local')
                        ->directory('imports/sbu')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                            'application/csv',
                            'application/vnd.oasis.opendocument.spreadsheet',
                        ])
                        ->required()
                        ->helperText('Gunakan tombol "Unduh Format SBU (.xlsx)" jika belum memiliki template.'),
                ])
                ->action(static function (array $data): void {
                    $relativePath = is_string($data['file'] ?? null) ? $data['file'] : '';

                    if ($relativePath === '') {
                        Notification::make()
                            ->title('File tidak valid')
                            ->danger()
                            ->send();

                        return;
                    }

                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = TravelRateExcelService::importFromPath($fullPath);

                        $body = "{$result['created']} wilayah baru ditambahkan, {$result['updated']} diperbarui";

                        if ($result['skipped'] > 0) {
                            $body .= ", {$result['skipped']} dilewati";
                        }

                        Notification::make()
                            ->title('Import SBU berhasil')
                            ->body($body.'.')
                            ->success()
                            ->send();
                    } catch (RuntimeException $exception) {
                        Notification::make()
                            ->title('Import SBU gagal')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Import SBU gagal')
                            ->body('Gagal membaca file Excel: '.$exception->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        Storage::disk('local')->delete($relativePath);
                    }
                }),
            CreateAction::make(),
        ];
    }
}
