<?php

namespace App\Filament\Resources\BudgetAccountResource\Pages;

use App\Filament\Resources\BudgetAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBudgetAccounts extends ManageRecords
{
    protected static string $resource = BudgetAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
