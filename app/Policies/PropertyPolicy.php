<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Support\Roles;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allowed($user, 'properties.view');
    }

    public function view(User $user, Property $property): bool
    {
        return $this->allowed($user, 'properties.view') && $this->visible($user, $property);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user, 'properties.create');
    }

    public function update(User $user, Property $property): bool
    {
        return $this->allowed($user, 'properties.edit') && $this->visible($user, $property);
    }

    public function delete(User $user, Property $property): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $property);
    }

    private function allowed(User $user, string $permission): bool
    {
        if (! $user->can($permission)) {
            return false;
        }

        return $user->canBrowseAgentsAndProperties() || $user->hasDirectPermission($permission);
    }

    private function visible(User $user, Property $property): bool
    {
        if (! $user->canSeeAllAgentsAndProperties() && ! $user->canAccessAllUnits() && (int) $property->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        return true;
    }
}
