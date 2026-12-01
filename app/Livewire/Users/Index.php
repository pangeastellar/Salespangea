<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Services\UserAdminService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function deactivate(int $userId, UserAdminService $admins): void
    {
        $admins->deactivate(auth()->user(), User::query()->findOrFail($userId));
        session()->flash('status', 'User deactivated.');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('users.view'), 403);

        return view('livewire.users.index', [
            'users' => User::query()->with('businessUnit', 'roles')
                ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
                ->when($this->search, fn ($query) => $query->where(function ($query) {
                    $term = '%'.$this->search.'%';
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                }))
                ->orderBy('name')
                ->paginate(15),
        ])->layout('components.layouts.app');
    }
}
