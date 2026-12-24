<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;
use App\Support\Roles;

class AgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allowed($user, 'agents.view');
    }

    public function view(User $user, Agent $agent): bool
    {
        return $this->allowed($user, 'agents.view') && $this->visible($user, $agent);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user, 'agents.create');
    }

    public function update(User $user, Agent $agent): bool
    {
        return $this->allowed($user, 'agents.edit') && $this->visible($user, $agent);
    }

    public function delete(User $user, Agent $agent): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $agent);
    }

    private function allowed(User $user, string $permission): bool
    {
        if (! $user->can($permission)) {
            return false;
        }

        return $user->canBrowseAgentsAndProperties() || $user->hasDirectPermission($permission);
    }

    private function visible(User $user, Agent $agent): bool
    {
        if (! $user->canSeeAllAgentsAndProperties() && ! $user->canAccessAllUnits() && (int) $agent->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        return true;
    }
}
