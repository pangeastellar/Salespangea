<?php

namespace App\Models;

use App\Support\Roles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'first_name', 'last_name', 'email', 'password', 'phone', 'profile_photo_path', 'business_unit_id', 'manager_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $full = trim(($user->first_name ?? '').' '.($user->last_name ?? ''));
            if ($full !== '') {
                $user->name = $full;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function nameParts(): array
    {
        $first = trim((string) $this->first_name);
        $last = trim((string) $this->last_name);

        if ($first === '' && $last === '') {
            $parts = preg_split('/\s+/', trim((string) $this->name), 2) ?: [];
            $first = $parts[0] ?? '';
            $last = $parts[1] ?? '';
        }

        return [$first, $last];
    }

    public function avatarUrl(): ?string
    {
        if (blank($this->profile_photo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->profile_photo_path);
    }

    public function businessUnit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function canAccessAllUnits(): bool
    {
        return $this->hasRole(Roles::SUPER_ADMIN) || $this->can('business-units.access-all');
    }

    public function canAccessMeta(): bool
    {
        return $this->can('meta.view')
            || $this->can('meta.create')
            || $this->can('meta.edit')
            || $this->can('meta.manage');
    }

    public function seesOnlyOwnedRecords(): bool
    {
        return $this->hasRole(Roles::SALES_EXECUTIVE)
            && ! $this->hasAnyRole([
                Roles::SUPER_ADMIN,
                Roles::ADMIN,
                Roles::SALES_MANAGER,
                Roles::MANAGEMENT,
            ]);
    }

    public function canBrowseAgentsAndProperties(): bool
    {
        if ($this->hasRole(Roles::SUPER_ADMIN) || $this->hasRole(Roles::ADMIN)) {
            return true;
        }

        return $this->hasRole(Roles::SALES_EXECUTIVE)
            && strtoupper((string) $this->businessUnit?->code) === 'PANGEA';
    }

    public function canSeeAllAgentsAndProperties(): bool
    {
        if ($this->hasRole(Roles::SUPER_ADMIN)) {
            return true;
        }

        return $this->hasRole(Roles::ADMIN)
            && strtoupper((string) $this->businessUnit?->code) === 'PFL';
    }

    public function seesOnlyOwnLeadsAndOpportunities(): bool
    {
        return $this->hasAnyRole([Roles::SALES_EXECUTIVE, Roles::SALES_MANAGER])
            && ! $this->hasAnyRole([
                Roles::SUPER_ADMIN,
                Roles::ADMIN,
                Roles::MANAGEMENT,
            ]);
    }

    public function seesFinanceStagesOnly(): bool
    {
        return $this->hasAnyRole([Roles::FINANCE_MANAGER, Roles::FINANCE_EXECUTIVE])
            && ! $this->hasAnyRole([
                Roles::SUPER_ADMIN,
                Roles::ADMIN,
                Roles::SALES_MANAGER,
                Roles::SALES_EXECUTIVE,
                Roles::MANAGEMENT,
            ]);
    }

    public function isLastActiveSuperAdmin(): bool
    {
        if (! $this->hasRole(Roles::SUPER_ADMIN) || ! $this->is_active) {
            return false;
        }

        return self::role(Roles::SUPER_ADMIN)->where('is_active', true)->count() === 1;
    }
}
