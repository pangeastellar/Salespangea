<?php

namespace App\Policies;

use App\Models\Opportunity;
use App\Models\User;
use App\Support\Roles;

class OpportunityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('opportunities.view');
    }

    public function view(User $user, Opportunity $opportunity): bool
    {
        if (! $user->can('opportunities.view') || ! $this->visible($user, $opportunity)) {
            return false;
        }

        if ($user->seesFinanceStagesOnly()) {
            return (bool) $opportunity->stage?->is_finance_visible;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('opportunities.create');
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $user->can('opportunities.edit') && $this->visible($user, $opportunity);
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $opportunity);
    }

    public function assign(User $user, Opportunity $opportunity): bool
    {
        return $user->can('opportunities.assign') && $this->visible($user, $opportunity);
    }

    private function visible(User $user, Opportunity $opportunity): bool
    {
        if (! $user->canAccessAllUnits() && (int) $opportunity->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        if ($user->seesOnlyOwnLeadsAndOpportunities()) {
            return (int) $opportunity->owner_id === (int) $user->id;
        }

        return true;
    }
}
