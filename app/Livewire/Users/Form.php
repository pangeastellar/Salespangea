<?php

namespace App\Livewire\Users;

use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\UserAdminService;
use App\Support\Permissions;
use App\Support\Roles;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    public ?int $userId = null;

    public array $user = [];

    public array $permissions = [];

    public function mount($record = null): void
    {
        $actor = auth()->user();
        $record = $record ? User::query()->with('roles', 'permissions')->findOrFail($record instanceof User ? $record->id : $record) : null;
        if ($record && ! $actor->canAccessAllUnits() && (int) $record->business_unit_id !== (int) $actor->business_unit_id) {
            abort(404);
        }
        if ($record?->hasRole(Roles::SUPER_ADMIN) && ! $actor->hasRole(Roles::SUPER_ADMIN)) {
            abort(403);
        }
        abort_unless($actor->can($record ? 'users.edit' : 'users.create'), 403);

        $this->userId = $record?->id;
        $this->user = [
            'name' => $record->name ?? '',
            'email' => $record->email ?? '',
            'phone' => $record->phone ?? '',
            'password' => '',
            'business_unit_id' => $record->business_unit_id ?? $actor->business_unit_id,
            'manager_id' => $record->manager_id ?? '',
            'role' => $record?->roles->first()?->name ?? Roles::SALES_EXECUTIVE,
            'is_active' => $record->is_active ?? true,
        ];
        foreach (Permissions::modules() as $module => $actions) {
            foreach ($actions as $action) {
                $this->permissions[$module][$action] = $record ? $record->hasDirectPermission($module.'.'.$action) : false;
            }
        }
    }

    public function save(UserAdminService $admins)
    {
        $this->validate([
            'user.name' => 'required|string|max:255',
            'user.email' => 'required|email|max:255|unique:users,email,'.($this->userId ?? 'NULL'),
            'user.password' => [$this->userId ? 'nullable' : 'required', 'string', 'min:8'],
            'user.role' => 'required',
        ]);
        $record = $this->userId ? User::query()->findOrFail($this->userId) : null;
        $admins->save(auth()->user(), array_merge($this->user, ['permissions' => $this->permissions]), $record);
        session()->flash('status', 'User saved.');

        return redirect()->route('users.index');
    }

    public function render()
    {
        $actor = auth()->user();
        $roles = Role::query()->orderBy('name')->get()->filter(function (Role $role) use ($actor) {
            if ($actor->hasRole(Roles::SUPER_ADMIN)) {
                return true;
            }

            return ! in_array($role->name, [Roles::SUPER_ADMIN, Roles::MANAGEMENT], true);
        });

        return view('livewire.users.form', [
            'roles' => $roles,
            'units' => $actor->canAccessAllUnits() ? BusinessUnit::query()->orderBy('name')->get() : BusinessUnit::query()->whereKey($actor->business_unit_id)->get(),
            'managers' => User::query()->where('is_active', true)->orderBy('name')->when(! $actor->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', $actor->business_unit_id))->get(),
            'modules' => Permissions::modules(),
        ])->layout('components.layouts.app');
    }
}
