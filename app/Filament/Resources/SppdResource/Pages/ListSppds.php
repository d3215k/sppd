<?php

namespace App\Filament\Resources\SppdResource\Pages;

use App\Filament\Resources\SppdResource;
use App\Models\Sppd;
use App\Support\SppdExcelExporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListSppds extends ListRecords
{
    protected static string $resource = SppdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Export Excel (.xlsx)')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('success')
                ->action(function (): BinaryFileResponse {
                    $query = $this->getFilteredTableQuery();

                    /** @var Collection<int, Sppd> $records */
                    $records = $query !== null
                        ? $query->with('participants')->orderByDesc('issued_date')->get()
                        : Sppd::query()->with('participants')->orderByDesc('issued_date')->get();

                    return SppdExcelExporter::download($records);
                }),
            CreateAction::make()->label('Buat SPPD'),
        ];
    }
}
