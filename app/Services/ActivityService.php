<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityService
{
    public function log(User $actor, Model $parent, array $data): Activity
    {
        abort_unless($actor->can('activities.create'), 403);

        return DB::transaction(function () use ($actor, $parent, $data) {
            $type = ActivityType::query()->whereKey($data['activity_type_id'])->firstOrFail();
            $businessUnitId = (int) $parent->getAttribute('business_unit_id');

            $activity = Activity::query()->create([
                'business_unit_id' => $businessUnitId,
                'lead_id' => $parent instanceof Lead ? $parent->id : ($parent instanceof Opportunity ? $parent->lead_id : null),
                'opportunity_id' => $parent instanceof Opportunity ? $parent->id : ($parent instanceof Lead ? $parent->opportunity_id : null),
                'account_id' => $parent instanceof Lead ? $parent->account_id : $parent->getAttribute('account_id'),
                'activity_type_id' => $type->id,
                'subject' => trim((string) $data['subject']),
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'activity_date' => $data['activity_date'] ?: now()->toDateString(),
                'start_time' => $data['start_time'] ?: null,
                'end_time' => $data['end_time'] ?: null,
                'assigned_to' => $data['assigned_to'] ?: $actor->id,
                'created_by' => $actor->id,
                'outcome' => trim((string) ($data['outcome'] ?? '')) ?: null,
                'next_follow_up_date' => $data['next_follow_up_date'] ?: null,
                'completed_at' => ! empty($data['completed']) ? now() : null,
            ]);

            if ($parent instanceof Lead) {
                $parent->update([
                    'last_activity_at' => now(),
                    'next_follow_up_date' => $activity->next_follow_up_date ?: $parent->next_follow_up_date,
                ]);
            }

            if ($activity->assigned_to && (int) $activity->assigned_to !== (int) $actor->id && in_array($type->group, ['task', 'follow_up'], true)) {
                User::query()->find($activity->assigned_to)?->notify(new TaskAssigned($activity));
            }

            return $activity;
        });
    }

    public function complete(User $actor, Activity $activity): void
    {
        abort_unless($actor->can('update', $activity), 403);
        $activity->update(['completed_at' => now()]);
    }
}
