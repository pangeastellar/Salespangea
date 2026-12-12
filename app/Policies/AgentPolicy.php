<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;
use App\Support\Roles;

class AgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canBrowseAgentsAndProperties() && $user->can('agents.view');
    }

    public function view(User $user, Agent $agent): bool
    {
        return $user->canBrowseAgentsAndProperties() && $user->can('agents.view') && $this->visible($user, $agent);
    }

    public function create(User $user): bool
    {
        return $user->canBrowseAgentsAndProperties() && $user->can('agents.create');
    }

    public function update(User $user, Agent $agent): bool
    {
        return $user->canBrowseAgentsAndProperties() && $user->can('agents.edit') && $this->visible($user, $agent);
    }

    public function delete(User $user, Agent $agent): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $agent);
    }

    private function visible(User $user, Agent $agent): bool
    {
        if (! $user->canSeeAllAgentsAndProperties() && ! $user->canAccessAllUnits() && (int) $agent->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        return true;
    }
}
