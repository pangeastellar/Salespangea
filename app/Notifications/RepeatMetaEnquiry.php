<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RepeatMetaEnquiry extends Notification
{
    use Queueable;

    public function __construct(public Lead $lead) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Meta enquiry repeated',
            'body' => trim($this->lead->full_name).' sent another Meta form.',
            'url' => route('leads.edit', $this->lead),
        ];
    }
}
