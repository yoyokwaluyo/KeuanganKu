<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Household yang dibuat user
    public function createdHouseholds(): HasMany
    {
        return $this->hasMany(Household::class, 'created_by');
    }

    // Semua household yang diikuti user
    public function households(): BelongsToMany
    {
        return $this->belongsToMany(
            Household::class,
            'household_members'
        )
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function householdMembers(): HasMany
    {
        return $this->hasMany(HouseholdMember::class);
    }

    public function createdAccounts(): HasMany
    {
        return $this->hasMany(Account::class, 'created_by');
    }

    public function createdTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by');
    }

    public function closedMonths(): HasMany
    {
        return $this->hasMany(MonthlyClosing::class, 'closed_by');
    }

    // Memeriksa akses ke panel Filament
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin';
    }
    // Mengambil daftar household pengguna
    public function getTenants(Panel $panel): Collection
    {
        return $this->households;
    }
    // Memastikan pengguna benar-benar anggota household tersebut
    public function canAccessTenant(Model $tenant): bool
    {
        return $this->households()
            ->whereKey($tenant->getKey())
            ->exists();
    }
}
