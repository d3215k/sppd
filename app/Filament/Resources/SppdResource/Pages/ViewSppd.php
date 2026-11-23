<?php

namespace App\Filament\Resources\SppdResource\Pages;

use App\Filament\Resources\SppdResource;
use App\Filament\Resources\SppdResource\Concerns\HasSppdEditorModeToggle;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSppd extends ViewRecord
{
    use HasSppdEditorModeToggle;

    protected static string $resource = SppdResource::class;

    protected function isDocumentReadOnly(): bool
    {
        return true;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->makeEditorModeToggleAction(),
            SppdResource::makePrintActionGroup(),
            EditAction::make()->label('Edit Langsung di Surat'),
        ];
    }
}
