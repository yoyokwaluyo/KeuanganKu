<?php

namespace App\Filament\Resources\HouseholdMembers\Tables;

use App\Filament\Resources\HouseholdMembers\Schemas\HouseholdMemberForm;
use App\Models\HouseholdMember;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Hash;

class HouseholdMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama Anggota')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('role')
                    ->label('Hak Akses')
                    ->formatStateUsing(function ($state): string {
                        $value = $state instanceof \BackedEnum
                            ? $state->value
                            : $state;

                        return match ($value) {
                            'owner' => 'Owner',
                            'admin' => 'Admin',
                            'member' => 'Member',
                            default => ucfirst((string) $value),
                        };
                    })
                    ->badge()
                    ->color(function ($state): string {
                        $value = $state instanceof \BackedEnum
                            ? $state->value
                            : $state;

                        return match ($value) {
                            'owner' => 'success',
                            'admin' => 'info',
                            default => 'gray',
                        };
                    }),

                TextColumn::make('joined_at')
                    ->label('Tanggal Bergabung')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Hak Akses')
                    ->options([
                        'owner' => 'Owner',
                        'admin' => 'Admin',
                        'member' => 'Member',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->schema(HouseholdMemberForm::components())
                    ->visible(
                        fn (HouseholdMember $record): bool =>
                            $record->role->value !== 'owner'
                    ),

                DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->visible(
                        fn (HouseholdMember $record): bool =>
                            $record->role->value !== 'owner'
                    ),
            ])

            
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Edit')
                        ->schema(HouseholdMemberForm::components())
                        ->visible(function (HouseholdMember $record): bool {
                            $user = Filament::auth()->user();
    
                            return $user !== null
                                && Gate::forUser($user)->allows('update', $record);
                        }),
    
                    Action::make('resetPassword')
                        ->label('Reset Password')
                        ->icon('heroicon-o-key')
                        ->color('warning')
                        ->modalHeading('Reset Password Pengguna')
                        ->modalDescription(
                            'Masukkan password baru untuk pengguna ini.'
                        )
                        ->schema([
                            TextInput::make('new_password')
                                ->label('Password Baru')
                                ->password()
                                ->revealable()
                                ->required()
                                ->minLength(8)
                                ->maxLength(255),
    
                            TextInput::make('password_confirmation')
                                ->label('Konfirmasi Password Baru')
                                ->password()
                                ->revealable()
                                ->required()
                                ->same('new_password')
                                ->dehydrated(false),
                        ])
                        ->action(function (
                            HouseholdMember $record,
                            array $data
                        ): void {
                            $user = Filament::auth()->user();
    
                            abort_unless(
                                $user !== null
                                && Gate::forUser($user)->allows(
                                    'resetPassword',
                                    $record
                                ),
                                403
                            );
    
                            $record->user()->update([
                                'password' => Hash::make($data['new_password']),
                            ]);
    
                            Notification::make()
                                ->title('Password berhasil direset')
                                ->body('Password pengguna telah diperbarui.')
                                ->success()
                                ->send();
                        })
                        ->visible(function (HouseholdMember $record): bool {
                            $user = Filament::auth()->user();
    
                            return $user !== null
                                && Gate::forUser($user)->allows(
                                    'resetPassword',
                                    $record
                                );
                        }),
    
                    DeleteAction::make()
                        ->label('Hapus')
                        ->requiresConfirmation()
                        ->visible(function (HouseholdMember $record): bool {
                            $user = Filament::auth()->user();
    
                            return $user !== null
                                && Gate::forUser($user)->allows('delete', $record);
                        }),
                ])
            ])

            ->defaultSort('joined_at', 'desc');
    }
}