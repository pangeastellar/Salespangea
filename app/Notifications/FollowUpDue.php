<?php

namespace App\Notifications;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowUpDue extends Notification
{
    use Queueable;

    public function __construct(public Activity $activity) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Follow-up due',
            'body' => $this->activity->subject,
            'url' => $this->activity->lead_id
                ? route('leads.show', $this->activity->lead_id)
                : route('dashboard'),
        ];
    }
}
