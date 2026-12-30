<?php

namespace App\Filament\Resources\Transactions\Pages;

use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Household;
use App\Services\TransactionService;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Transaksi')
                ->icon('heroicon-o-plus')
                ->modalWidth('2xl')
                ->schema(
                    \App\Filament\Resources\Transactions\Schemas\TransactionForm::components()
                )
                ->using(function (array $data) {
                    $tenant = Filament::getTenant();

                    abort_unless($tenant instanceof Household, 403);

                    return app(TransactionService::class)
                        ->create($tenant, $data);
                }),
        ];
    }
}