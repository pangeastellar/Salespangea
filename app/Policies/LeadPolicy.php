<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;
use App\Support\Roles;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can('leads.view') && $this->visible($user, $lead);
    }

    public function create(User $user): bool
    {
        return $user->can('leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can('leads.edit') && $this->visible($user, $lead) && ! $lead->converted_at;
    }

    public function archive(User $user, Lead $lead): bool
    {
        return $user->can('leads.edit') && $this->visible($user, $lead);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $lead);
    }

    public function assign(User $user, Lead $lead): bool
    {
        return $user->can('leads.assign') && $this->visible($user, $lead);
    }

    private function visible(User $user, Lead $lead): bool
    {
        if (! $user->canAccessAllUnits() && (int) $lead->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        if ($user->seesOnlyOwnLeadsAndOpportunities()) {
            return (int) $lead->owner_id === (int) $user->id;
        }

        return true;
    }
}
