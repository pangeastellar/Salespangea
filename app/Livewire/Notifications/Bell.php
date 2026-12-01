<?php

namespace App\Livewire\Notifications;

use Livewire\Component;

class Bell extends Component
{
    public function markRead(string $id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->first();
        if (! $notification) {
            return null;
        }
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('dashboard'));
    }

    public function render()
    {
        return view('livewire.notifications.bell', [
            'items' => auth()->user()->unreadNotifications()->latest()->limit(8)->get(),
        ]);
    }
}
