<?php

namespace App\Filament\Resources\SppdResource\Pages;

use App\Filament\Resources\SppdResource;
use App\Filament\Resources\SppdResource\Concerns\HasSppdEditorModeToggle;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSppd extends EditRecord
{
    use HasSppdEditorModeToggle;

    protected static string $resource = SppdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->makeEditorModeToggleAction(),
            SppdResource::makePrintActionGroup(),
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
