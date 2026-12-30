<?php

namespace App\Policies;

use App\Models\HouseholdMember;
use App\Models\User;
use Filament\Facades\Filament;

class HouseholdMemberPolicy
{
    /**
     * Ambil role user pada rumah tangga yang sedang aktif.
     */
    private function currentRole(User $user): ?string
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return null;
        }

        $membership = HouseholdMember::query()
            ->where('household_id', $tenant->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if (! $membership) {
            return null;
        }

        $role = $membership->role;

        return $role instanceof \BackedEnum
            ? $role->value
            : (string) $role;
    }

    /**
     * Pastikan record anggota berasal dari rumah tangga aktif.
     */
    private function belongsToCurrentTenant(
        HouseholdMember $record
    ): bool {
        $tenant = Filament::getTenant();

        return $tenant !== null
            && (string) $record->household_id === (string) $tenant->getKey();
    }

    public function viewAny(User $user): bool
    {
        return in_array(
            $this->currentRole($user),
            ['owner', 'admin', 'member'],
            true
        );
    }

    public function view(
        User $user,
        HouseholdMember $householdMember
    ): bool {
        return $this->belongsToCurrentTenant($householdMember)
            && $this->currentRole($user) !== null;
    }

    public function create(User $user): bool
    {
        return in_array(
            $this->currentRole($user),
            ['owner', 'admin'],
            true
        );
    }

    public function update(
        User $user,
        HouseholdMember $householdMember
    ): bool {
        if (! $this->belongsToCurrentTenant($householdMember)) {
            return false;
        }

        $actorRole = $this->currentRole($user);

        $targetRole = $householdMember->role instanceof \BackedEnum
            ? $householdMember->role->value
            : (string) $householdMember->role;

        if ($targetRole === 'owner') {
            return false;
        }

        if ($actorRole === 'owner') {
            return true;
        }

        return $actorRole === 'admin'
            && $targetRole === 'member';
    }

    public function delete(
        User $user,
        HouseholdMember $householdMember
    ): bool {
        if (! $this->belongsToCurrentTenant($householdMember)) {
            return false;
        }

        $actorRole = $this->currentRole($user);

        $targetRole = $householdMember->role instanceof \BackedEnum
            ? $householdMember->role->value
            : (string) $householdMember->role;

        if ($targetRole === 'owner') {
            return false;
        }

        if ($actorRole === 'owner') {
            return true;
        }

        return $actorRole === 'admin'
            && $targetRole === 'member';
    }

    /**
     * Nonaktifkan bulk delete agar pemeriksaan per record tetap berlaku.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    // reset password
    public function resetPassword(
        User $user,
        HouseholdMember $householdMember
    ): bool {
        // Pastikan target berasal dari rumah tangga aktif.
        if (! $this->belongsToCurrentTenant($householdMember)) {
            return false;
        }

        $actorRole = $this->currentRole($user);

        // Owner boleh reset password semua anggota,
        // termasuk password miliknya sendiri.
        if ($actorRole === 'owner') {
            return true;
        }

        // Admin dan Member hanya boleh reset password sendiri.
        return in_array($actorRole, ['admin', 'member'], true)
            && (string) $householdMember->user_id
                === (string) $user->getKey();
    }

}