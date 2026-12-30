<?php

namespace App\Filament\Resources\SavingsGoals\Pages;

use App\Filament\Resources\SavingsGoals\SavingsGoalResource;
use App\Filament\Resources\SavingsGoals\Schemas\SavingsGoalForm;
use App\Models\Household;
use App\Services\SavingsGoalService;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListSavingsGoals extends ListRecords
{
    protected static string $resource = SavingsGoalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Target Tabungan')
                ->icon('heroicon-o-plus')
                ->modalWidth('lg')
                ->schema(SavingsGoalForm::components())
                ->using(function (array $data) {
                    $tenant = Filament::getTenant();

                    abort_unless(
                        $tenant instanceof Household,
                        403
                    );

                    return app(SavingsGoalService::class)
                        ->create($tenant, $data);
                }),
        ];
    }
}