<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\Filament\Resources\Budgets\BudgetResource;
use App\Models\Household;
use App\Services\BudgetService;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListBudgets extends ListRecords
{
    protected static string $resource = BudgetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Anggaran')
                ->icon('heroicon-o-plus')
                ->modalWidth('lg')
                ->schema(
                    \App\Filament\Resources\Budgets\Schemas\BudgetForm::components()
                )
                ->using(function (array $data) {
                    $tenant = Filament::getTenant();

                    abort_unless($tenant instanceof Household, 403);

                    return app(BudgetService::class)
                        ->create($tenant, $data);
                }),
        ];
    }
}