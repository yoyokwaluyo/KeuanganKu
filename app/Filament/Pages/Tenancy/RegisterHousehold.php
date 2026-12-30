<?php

namespace App\Filament\Pages\Tenancy;

use App\Enums\HouseholdRole;
use App\Models\Household;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RegisterHousehold extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Buat Rumah Tangga';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Rumah Tangga')
                    ->placeholder('Contoh: Rumah Tangga Kami')
                    ->required()
                    ->maxLength(150),

                TextInput::make('currency')
                    ->label('Mata Uang')
                    ->default('IDR')
                    ->required()
                    ->length(3)
                    ->disabled(),
            ]);
    }

    protected function handleRegistration(array $data): Household
    {
        return DB::transaction(function () use ($data) {

            $household = Household::create([
                'created_by' => Auth::user()->getAuthIdentifier(),
                'name' => $data['name'],
                'currency' => 'IDR',
            ]);

            $household->members()->create([
                'user_id' => Auth::user()->getAuthIdentifier(),
                'role' => HouseholdRole::OWNER->value,
                'joined_at' => now(),
            ]);

            return $household;
        });
    }
}