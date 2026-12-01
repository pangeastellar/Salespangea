<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\FollowUpDue;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'crm:send-follow-up-reminders';

    protected $description = 'Notify assignees about follow-ups due today';

    public function handle(): int
    {
        $activities = Activity::withoutGlobalScopes()
            ->whereDate('next_follow_up_date', today())
            ->whereNull('completed_at')
            ->whereNotNull('assigned_to')
            ->where(function ($query) {
                $query->whereNull('follow_up_notified_on')
                    ->orWhereDate('follow_up_notified_on', '<', today());
            })
            ->get();

        foreach ($activities as $activity) {
            $user = User::query()->whereKey($activity->assigned_to)->where('is_active', true)->first();
            $user?->notify(new FollowUpDue($activity));
            $activity->forceFill(['follow_up_notified_on' => today()])->saveQuietly();
        }

        $this->info('Sent '.$activities->count().' follow-up reminder(s).');

        return self::SUCCESS;
    }
}
