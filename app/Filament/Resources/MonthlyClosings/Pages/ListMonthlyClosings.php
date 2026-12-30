<?php

namespace App\Filament\Resources\MonthlyClosings\Pages;

use App\Filament\Resources\MonthlyClosings\MonthlyClosingResource;
use App\Models\Household;
use App\Services\MonthlyClosingService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\ValidationException;

class ListMonthlyClosings extends ListRecords
{
    protected static string $resource = MonthlyClosingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('closePeriod')
                ->label('Tutup Buku')
                ->icon('heroicon-o-lock-closed')
                ->color('primary')
                ->modalHeading('Tutup Buku Bulanan')
                ->modalDescription(
                    'Pilih periode bulan yang ingin ditutup. Periode yang sudah dikunci tidak dapat digunakan untuk transaksi baru atau perubahan transaksi.'
                )
                ->schema([
                    DatePicker::make('period')
                        ->label('Periode Bulan')
                        ->native(false)
                        ->displayFormat('F Y')
                        ->format('Y-m-d')
                        ->maxDate(
                            now(config('app.timezone'))
                                ->startOfMonth()
                                ->subDay()
                        )
                        ->required()
                        ->helperText(
                            'Hanya bulan yang sudah berlalu yang dapat ditutup.'
                        ),
                ])
                ->modalSubmitActionLabel('Tutup Periode')
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $tenant = Filament::getTenant();

                    abort_unless($tenant instanceof Household, 403);

                    try {
                        app(MonthlyClosingService::class)->close(
                            $tenant,
                            Carbon::parse($data['period'])->toDateString()
                        );

                        Notification::make()
                            ->success()
                            ->title('Tutup Buku Berhasil')
                            ->body('Periode keuangan berhasil dikunci.')
                            ->send();

                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Tutup Buku Gagal')
                            ->body(
                                collect($exception->errors())
                                    ->flatten()
                                    ->first() ?? 'Terjadi kesalahan.'
                            )
                            ->send();

                        throw $exception;
                    }
                }),
        ];
    }
}