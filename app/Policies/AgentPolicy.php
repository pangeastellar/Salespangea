<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;

class AgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('agents.view');
    }

    public function view(User $user, Agent $agent): bool
    {
        return $user->can('agents.view') && $this->visible($user, $agent);
    }

    public function create(User $user): bool
    {
        return $user->can('agents.create');
    }

    public function update(User $user, Agent $agent): bool
    {
        return $user->can('agents.edit') && $this->visible($user, $agent);
    }

    public function delete(User $user, Agent $agent): bool
    {
        return $user->can('agents.delete') && $this->visible($user, $agent);
    }

    private function visible(User $user, Agent $agent): bool
    {
        if (! $user->canAccessAllUnits() && (int) $agent->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        if ($user->seesOnlyOwnedRecords()) {
            return (int) $agent->owner_id === (int) $user->id;
        }

        return true;
    }
}
