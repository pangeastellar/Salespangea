<?php

namespace App\Notifications;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskAssigned extends Notification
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
            'title' => 'Task assigned',
            'body' => $this->activity->subject,
            'url' => $this->activity->lead_id
                ? route('leads.edit', $this->activity->lead_id)
                : ($this->activity->opportunity_id ? route('opportunities.edit', $this->activity->opportunity_id) : route('dashboard')),
        ];
    }
}
