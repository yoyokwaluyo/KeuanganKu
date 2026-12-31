<?php

namespace App\Filament\Resources\Accounts\Tables;

use App\Enums\AccountType;
use App\Filament\Resources\Accounts\Schemas\AccountForm;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ActionGroup;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class AccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Rekening')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(
                        fn ($state) => $state instanceof AccountType
                            ? $state->label()
                            : $state
                    )
                    ->badge()
                    ->color(
                        fn ($state) => $state instanceof AccountType
                            ? $state->color()
                            : 'gray'
                    ),

                TextColumn::make('account_number')
                    ->label('Nomor Rekening')
                    ->placeholder('-'),

                TextColumn::make('initial_balance')
                    ->label('Saldo Awal')
                    ->formatStateUsing(
                        fn ($state) => 'Rp ' . number_format(
                            (float) $state,
                            2,
                            ',',
                            '.'
                        )
                    )
                    ->sortable(),
                    
                // data dari perhitungan otomatis di model account getCurrentBalanceAttribute
                TextColumn::make('current_balance')
                    ->label('Saldo Saat Ini')
                    ->money('IDR', locale: 'id')
                    ->sortable(false),

                TextColumn::make('opening_balance_date')
                    ->label('Tanggal Saldo')
                    ->date('d M Y'),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis Rekening')
                    ->options(
                        collect(AccountType::cases())
                            ->mapWithKeys(fn ($type) => [
                                $type->value => $type->label(),
                            ])
                            ->all()
                    ),

                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Aktif',
                        0 => 'Nonaktif',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Edit')
                        ->schema(AccountForm::components()),
                    
                    DeleteAction::make()
                        ->label('Hapus')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Rekening')
                        ->modalDescription(
                            'Apakah Anda yakin ingin menghapus rekening ini? Tindakan ini tidak dapat dibatalkan.'
                        )
                        ->modalSubmitActionLabel('Ya, Hapus')
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Rekening Berhasil Dihapus')
                                ->body('Data rekening telah berhasil dihapus.')
                        ),
                ])
            ])
            ->defaultSort('name');
    }
}