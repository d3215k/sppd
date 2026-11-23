<?php

namespace App\Filament\Resources\ClassificationCodeResource\Pages;

use App\Filament\Resources\ClassificationCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageClassificationCodes extends ManageRecords
{
    protected static string $resource = ClassificationCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
