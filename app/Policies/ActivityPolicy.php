<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('activities.view');
    }

    public function view(User $user, Activity $activity): bool
    {
        if (! $user->can('activities.view')) {
            return false;
        }
        if (! $user->canAccessAllUnits() && (int) $activity->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }
        if (! $user->seesOnlyOwnedRecords()) {
            return true;
        }

        return (int) $activity->assigned_to === (int) $user->id
            || (int) $activity->created_by === (int) $user->id
            || ($activity->lead_id && Lead::query()->whereKey($activity->lead_id)->exists())
            || ($activity->opportunity_id && Opportunity::query()->whereKey($activity->opportunity_id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->can('activities.create');
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->can('activities.edit') && $this->view($user, $activity);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $user->can('activities.delete') && $this->view($user, $activity);
    }
}
