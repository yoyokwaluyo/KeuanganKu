<?php

namespace App\Filament\Resources\HouseholdMembers\Schemas;

use App\Models\HouseholdMember;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HouseholdMemberForm
{
    public static function components(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(255)
                ->visibleOn('create'),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->unique(table: 'users', column: 'email')
                ->maxLength(255)
                ->visibleOn('create'),

            TextInput::make('password')
                ->label('Password')
                ->password()
                ->revealable()
                ->required()
                ->minLength(8)
                ->visibleOn('create'),

            Select::make('role')
                ->label('Hak Akses')
                ->options(function (): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return [];
                    }

                    $membership = HouseholdMember::query()
                        ->where('household_id', $tenant->getKey())
                        ->where('user_id', Filament::auth()->id())
                        ->first();

                    $role = $membership?->role;

                    $role = $role instanceof \BackedEnum
                        ? $role->value
                        : $role;

                    return $role === 'owner'
                        ? [
                            'admin' => 'Admin',
                            'member' => 'Member',
                        ]
                        : [
                            'member' => 'Member',
                        ];
                })
                ->default('member')
                ->required()
                ->native(false),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }
}