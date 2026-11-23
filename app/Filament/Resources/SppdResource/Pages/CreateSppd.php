<?php

namespace App\Filament\Resources\SppdResource\Pages;

use App\Filament\Resources\SppdResource;
use App\Filament\Resources\SppdResource\Concerns\HasSppdEditorModeToggle;
use Filament\Resources\Pages\CreateRecord;

class CreateSppd extends CreateRecord
{
    use HasSppdEditorModeToggle;

    protected static string $resource = SppdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->makeEditorModeToggleAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
