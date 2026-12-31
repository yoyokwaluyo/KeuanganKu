<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Enums\CategoryType;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Kategori')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('parent.name')
                    ->label('Kategori Induk')
                    ->placeholder('-'),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(
                        fn ($state) => $state instanceof CategoryType
                            ? $state->label()
                            : $state
                    )
                    ->badge()
                    ->color(
                        fn ($state) =>
                            ($state instanceof CategoryType
                                ? $state->value
                                : $state) === 'income'
                                    ? 'success'
                                    : 'danger'
                    ),

                TextColumn::make('icon')
                    ->label('Icon')
                    ->placeholder('-'),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'income' => 'Income',
                        'expense' => 'Expense',
                    ]),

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
                        ->schema(CategoryForm::components()),

                    DeleteAction::make()
                        ->label('Hapus')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Kategori')
                        ->modalDescription(
                            'Apakah Anda yakin ingin menghapus kategori ini? Tindakan ini tidak dapat dibatalkan.'
                        )
                        ->modalSubmitActionLabel('Ya, Hapus')
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Kategori Berhasil Dihapus')
                                ->body('Data kategori telah berhasil dihapus.')
                        ),
                ])
            ])
            ->defaultSort('name');
    }
}