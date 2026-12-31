<?php

namespace App\Filament\Resources\SavingsGoals\Tables;

use App\Filament\Forms\Components\AmountInput;
use App\Filament\Resources\SavingsGoals\Schemas\ContributionForm;
use App\Models\Household;
use App\Models\SavingsGoal;
use App\Models\SavingsGoalContribution;
use App\Services\SavingsGoalContributionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\DB;

class SavingsGoalsTable
{
    private static function formatRupiah(mixed $value): string
    {
        return 'Rp ' . rtrim(
            rtrim(number_format((float) $value, 2, ',', '.'), '0'),
            ','
        );
    }

    private static function contributionOptions(SavingsGoal $record): array
    {
        return $record->contributions()
            ->orderByDesc('contribution_date')
            ->get()
            ->mapWithKeys(fn (SavingsGoalContribution $item) => [
                $item->getKey() => sprintf(
                    '%s | %s | %s',
                    $item->type === 'contribution' ? 'Setoran' : 'Penarikan',
                    $item->contribution_date->format('d/m/Y H:i'),
                    self::formatRupiah($item->amount)
                ),
            ])
            ->all();
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Target')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('target_amount')
                    ->label('Target')
                    ->weight('semibold')
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('collected_amount')
                    ->label('Terkumpul')
                    ->weight('semibold')
                    ->color('success')
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->alignEnd(),

                TextColumn::make('remaining_amount')
                    ->label('Kurang')
                    ->weight('semibold')
                    ->color('danger')
                    ->formatStateUsing(
                        fn ($state) => self::formatRupiah($state)
                    )
                    ->alignEnd(),

                TextColumn::make('progress_percentage')
                    ->label('Progres')
                    ->alignCenter()
                    ->formatStateUsing(
                        fn ($state) => number_format(
                            (float) $state,
                            1,
                            ',',
                            '.'
                        ) . '%'
                    )
                    ->badge()
                    ->color(fn ($state) =>
                        (float) $state >= 100 ? 'success' : 'info'
                    ),

                TextColumn::make('target_date')
                    ->label('Tanggal Target')
                    ->alignCenter()
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'active' => 'Aktif',
                        'completed' => 'Tercapai',
                        'cancelled' => 'Dibatalkan',
                        default => ucfirst((string) $state),
                    })
                    ->color(fn ($state) => match (
                        $state instanceof \BackedEnum
                            ? $state->value
                            : $state
                    ) {
                        'active' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Aktif',
                        'completed' => 'Tercapai',
                        'cancelled' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    
                    Action::make('addContribution')
                        ->label('Tambah Setoran')
                        ->icon('heroicon-o-arrow-down-circle')
                        ->color('success')
                        ->modalHeading('Tambah Setoran Tabungan')
                        ->modalWidth('lg')
                        ->schema(ContributionForm::components())
                        ->fillForm([
                            'type' => 'contribution',
                        ])
                        ->action(function (
                            SavingsGoal $record,
                            array $data
                        ): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            app(SavingsGoalContributionService::class)
                                ->create($tenant, $record, $data);

                            Notification::make()
                                ->success()
                                ->title('Setoran Berhasil')
                                ->body('Setoran tabungan berhasil dicatat.')
                                ->send();
                        }),

                    Action::make('withdrawal')
                        ->label('Tarik Dana')
                        ->icon('heroicon-o-arrow-up-circle')
                        ->color('danger')
                        ->modalHeading('Penarikan Dana Tabungan')
                        ->modalWidth('lg')
                        ->schema(ContributionForm::components())
                        ->fillForm([
                            'type' => 'withdrawal',
                        ])
                        ->action(function (
                            SavingsGoal $record,
                            array $data
                        ): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            app(SavingsGoalContributionService::class)
                                ->create($tenant, $record, $data);

                            Notification::make()
                                ->success()
                                ->title('Penarikan Berhasil')
                                ->body('Penarikan dana berhasil dicatat.')
                                ->send();
                        }),

                    Action::make('history')
                        ->label('Riwayat')
                        ->icon('heroicon-o-clock')
                        ->color('gray')
                        ->modalHeading(fn (SavingsGoal $record) =>
                            'Riwayat Tabungan: ' . $record->name
                        )
                        ->modalWidth('3xl')
                        ->modalSubmitAction(false)
                        ->modalCancelAction(false)
                        ->modalContent(function (
                            SavingsGoal $record
                        ): View {
                            return view(
                                'filament.resources.savings-goals.contribution-history',
                                [
                                    'contributions' => $record->contributions()
                                        ->with(['account', 'creator'])
                                        ->orderByDesc('contribution_date')
                                        ->get(),
                                    'record' => $record,
                                ]
                            );
                        }),

                    Action::make('editContribution')
                        ->label('Edit Kontribusi')
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                        ->modalWidth('lg')
                        ->schema(fn (SavingsGoal $record): array => [
                            Select::make('contribution_id')
                                ->label('Pilih Riwayat')
                                ->options(self::contributionOptions($record))
                                ->searchable()
                                ->native(false)
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (
                                    $state,
                                    Set $set
                                ) use ($record): void {
                                    $item = $record->contributions()
                                        ->find($state);

                                    if (! $item) {
                                        return;
                                    }

                                    $set('type', $item->type);

                                    $set(
                                        'amount',
                                        rtrim(
                                            rtrim(
                                                number_format(
                                                    (float) $item->amount,
                                                    2,
                                                    ',',
                                                    '.'
                                                ),
                                                '0'
                                            ),
                                            ','
                                        )
                                    );

                                    $set('account_id', $item->account_id);

                                    $set(
                                        'contribution_date',
                                        $item->contribution_date
                                            ->format('Y-m-d H:i:s')
                                    );

                                    $set('description', $item->description);
                                }),

                            ToggleButtons::make('type')
                                ->label('Jenis Aktivitas')
                                ->options([
                                    'contribution' => 'Setoran',
                                    'withdrawal' => 'Penarikan',
                                ])
                                ->colors([
                                    'contribution' => 'success',
                                    'withdrawal' => 'danger',
                                ])
                                ->inline()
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
                                ->nullable(),

                            DateTimePicker::make('contribution_date')
                                ->label('Tanggal dan Waktu')
                                ->native(false)
                                ->displayFormat('d/m/Y H:i')
                                ->seconds(false)
                                ->timezone('Asia/Jakarta')
                                ->required(),

                            Textarea::make('description')
                                ->label('Keterangan')
                                ->rows(3)
                                ->maxLength(1000),
                        ])
                        ->action(function (
                            SavingsGoal $record,
                            array $data
                        ): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            $contribution = $record->contributions()
                                ->findOrFail($data['contribution_id']);

                            app(SavingsGoalContributionService::class)
                                ->update(
                                    $tenant,
                                    $record,
                                    $contribution,
                                    $data
                                );

                            Notification::make()
                                ->success()
                                ->title('Kontribusi Diperbarui')
                                ->body('Riwayat kontribusi berhasil diperbarui.')
                                ->send();
                        }),

                    Action::make('deleteContribution')
                        ->label('Hapus Kontribusi')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Riwayat Kontribusi')
                        ->modalDescription(
                            'Riwayat yang dipilih akan dihapus dan jumlah tabungan akan dihitung ulang.'
                        )
                        ->modalSubmitActionLabel('Ya, Hapus')
                        ->schema(fn (SavingsGoal $record): array => [
                            Select::make('contribution_id')
                                ->label('Pilih Riwayat')
                                ->options(self::contributionOptions($record))
                                ->searchable()
                                ->native(false)
                                ->required(),
                        ])
                        ->action(function (
                            SavingsGoal $record,
                            array $data
                        ): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            $contribution = $record->contributions()
                                ->findOrFail($data['contribution_id']);

                            app(SavingsGoalContributionService::class)
                                ->delete(
                                    $tenant,
                                    $record,
                                    $contribution
                                );

                            Notification::make()
                                ->success()
                                ->title('Kontribusi Dihapus')
                                ->body('Riwayat berhasil dihapus dan progres dihitung ulang.')
                                ->send();
                        }),

                    EditAction::make()
                        ->label('Edit Target')
                        ->modalWidth('lg'),

                    DeleteAction::make()
                        ->label('Hapus Target')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Target Tabungan')
                        ->modalDescription(
                            'Apakah Anda yakin ingin menghapus target tabungan ini? Seluruh riwayat setoran dan penarikan yang terkait juga akan dihapus. Tindakan ini tidak dapat dibatalkan.'
                        )
                        ->modalSubmitActionLabel('Ya, Hapus Target')
                        ->successNotificationTitle('Target tabungan berhasil dihapus')
                        ->using(function (SavingsGoal $record): void {
                            $tenant = Filament::getTenant();

                            abort_unless($tenant instanceof Household, 403);

                            DB::transaction(function () use ($tenant, $record) {
                                $goal = SavingsGoal::query()
                                    ->where('household_id', $tenant->getKey())
                                    ->lockForUpdate()
                                    ->findOrFail($record->getKey());

                                // Hapus seluruh riwayat kontribusi.
                                $goal->contributions()->delete();

                                // Hapus target tabungan.
                                $goal->delete();
                            });

                            Notification::make()
                                ->success()
                                ->title('Target Tabungan Berhasil Dihapus')
                                ->body('Target dan seluruh riwayat kontribusinya berhasil dihapus.')
                                ->send();
                        }),
                ])
            ])
            ->defaultSort('created_at', 'desc');
    }
}