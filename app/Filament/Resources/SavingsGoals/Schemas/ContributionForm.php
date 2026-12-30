<?php

namespace App\Filament\Resources\SavingsGoals\Schemas;

use App\Filament\Forms\Components\AmountInput;
use App\Models\Household;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Schema;

class ContributionForm
{
    public static function components(): array
    {
        return [
            ToggleButtons::make('type')
                ->label('Jenis Aktivitas')
                ->options([
                    'contribution' => 'Setoran',
                    'withdrawal' => 'Penarikan',
                ])
                ->icons([
                    'contribution' => 'heroicon-o-arrow-down-circle',
                    'withdrawal' => 'heroicon-o-arrow-up-circle',
                ])
                ->colors([
                    'contribution' => 'success',
                    'withdrawal' => 'danger',
                ])
                ->inline()
                ->default('contribution')
                ->required(),

            AmountInput::make('amount', 'Nominal'),

            Select::make('account_id')
                ->label('Rekening (Opsional)')
                ->options(function (): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant instanceof Household) {
                        return [];
                    }

                    return $tenant->accounts()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->nullable()
                ->helperText('Hanya sebagai informasi sumber atau tujuan dana. Tidak mengubah saldo rekening.'),

            DateTimePicker::make('contribution_date')
                ->label('Tanggal dan Waktu')
                ->native(false)
                ->displayFormat('d/m/Y H:i')
                ->seconds(false)
                ->timezone('Asia/Jakarta')
                ->default(now('Asia/Jakarta'))
                ->required(),

            Textarea::make('description')
                ->label('Keterangan')
                ->rows(3)
                ->maxLength(1000)
                ->columnSpanFull(),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }
}