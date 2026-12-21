<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\User;
use App\Services\UserAdminService;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use DeletesAsSuperAdmin;
    use WithPagination;

    public string $search = '';

    public function deactivate(int $userId, UserAdminService $admins): void
    {
        $admins->deactivate(auth()->user(), User::query()->findOrFail($userId));
        session()->flash('status', 'User deactivated.');
    }

    public function resendCredentials(int $userId, UserAdminService $admins): void
    {
        $admins->resendCredentials(auth()->user(), User::query()->findOrFail($userId));
        session()->flash('status', 'Login details were emailed.');
    }

    public function deleteEntry(int $id, UserAdminService $admins): void
    {
        $user = User::query()->findOrFail($id);
        $this->ensureSuperAdmin();
        try {
            $admins->delete(auth()->user(), $user);
        } catch (ValidationException $exception) {
            $this->deletionBlocked($exception);

            return;
        } catch (QueryException) {
            session()->flash('status', 'This entry is still linked to other records and was not deleted.');

            return;
        }
        session()->flash('status', 'User removed.');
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
