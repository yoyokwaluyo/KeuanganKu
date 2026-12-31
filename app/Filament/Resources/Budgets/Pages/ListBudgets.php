<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\Filament\Resources\Budgets\BudgetResource;
use App\Models\Household;
use App\Services\BudgetService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\ValidationException;

class ListBudgets extends ListRecords
{
    protected static string $resource = BudgetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copyPreviousMonth')
                ->label('Copy Anggaran Bulan Sebelumnya')
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Copy Anggaran Bulan Sebelumnya')
                ->modalDescription(
                    'Seluruh kategori dan nominal anggaran bulan sebelumnya akan disalin ke bulan berjalan. Anggaran yang sudah tersedia tidak akan ditimpa.'
                )
                ->modalSubmitActionLabel('Ya, Copy Anggaran')
                ->action(function () {
                    $tenant = Filament::getTenant();

                    abort_unless($tenant instanceof Household, 403);

                    try {
                        $result = app(BudgetService::class)
                            ->copyPreviousMonth($tenant);

                        Notification::make()
                            ->title('Copy anggaran selesai')
                            ->body(
                                "Berhasil menambahkan {$result['created']} anggaran. {$result['skipped']} anggaran dilewati karena sudah tersedia."
                            )
                            ->success()
                            ->send();

                        $this->resetTable();

                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('Copy anggaran gagal')
                            ->body(
                                collect($exception->errors())
                                    ->flatten()
                                    ->implode(' ')
                            )
                            ->danger()
                            ->send();
                    }
                }),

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