<?php

namespace App\Filament\Resources\HouseholdMembers\Pages;

use App\Filament\Resources\HouseholdMembers\HouseholdMemberResource;
use App\Models\HouseholdMember;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ListHouseholdMembers extends ListRecords
{
    protected static string $resource = HouseholdMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah User')
                ->icon('heroicon-o-user-plus')
                ->visible(function (): bool {
                    $tenant = Filament::getTenant();

                    if (! $tenant) {
                        return false;
                    }

                    $membership = $tenant->members()
                        ->where('user_id', Filament::auth()->id())
                        ->first();

                    $role = $membership?->role;

                    $role = $role instanceof \BackedEnum
                        ? $role->value
                        : $role;

                    return in_array($role, ['owner', 'admin'], true);
                })
                ->schema(
                    \App\Filament\Resources\HouseholdMembers\Schemas\HouseholdMemberForm::components()
                )
                ->using(function (array $data): HouseholdMember {
                    $tenant = Filament::getTenant();

                    abort_unless($tenant, 403);

                    return DB::transaction(function () use ($data, $tenant) {
                        $membership = $tenant->members()
                            ->where('user_id', Filament::auth()->id())
                            ->first();

                        $actorRole = $membership?->role;

                        $actorRole = $actorRole instanceof \BackedEnum
                            ? $actorRole->value
                            : $actorRole;

                        if (! in_array($actorRole, ['owner', 'admin'], true)) {
                            abort(403);
                        }

                        if (
                            $actorRole === 'admin'
                            && $data['role'] !== 'member'
                        ) {
                            throw ValidationException::withMessages([
                                'role' => 'Admin hanya dapat menambahkan Member.',
                            ]);
                        }

                        $user = User::create([
                            'name' => $data['name'],
                            'email' => strtolower(trim($data['email'])),
                            'password' => Hash::make($data['password']),
                        ]);

                        return $tenant->members()->create([
                            'user_id' => $user->getKey(),
                            'role' => $data['role'],
                            'joined_at' => now(),
                        ]);
                    });
                }),
        ];
    }
}