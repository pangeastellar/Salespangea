<?php

namespace App\Livewire\Roles;

use App\Support\Permissions;
use App\Support\Roles;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class Matrix extends Component
{
    public array $matrix = [];

    public ?string $statusMessage = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('roles.view'), 403);
        foreach (Role::query()->with('permissions')->orderBy('name')->get() as $role) {
            foreach (Permissions::modules() as $module => $actions) {
                foreach ($actions as $action) {
                    $this->matrix[$role->id][$module][$action] = $role->hasPermissionTo($module.'.'.$action);
                }
            }
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->hasRole(Roles::SUPER_ADMIN), 403);
        foreach ($this->matrix as $roleId => $grants) {
            $role = Role::query()->findOrFail($roleId);
            if ($role->name === Roles::SUPER_ADMIN) {
                $role->syncPermissions(Permissions::all());

                continue;
            }
            $names = [];
            foreach ($grants as $module => $actions) {
                foreach ($actions as $action => $enabled) {
                    if ($enabled) {
                        $names[] = $module.'.'.$action;
                    }
                }
            }
            $role->syncPermissions($names);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->statusMessage = 'Role permissions saved successfully.';
        session()->flash('status', $this->statusMessage);
    }

    public function render()
    {
        return view('livewire.roles.matrix', [
            'roles' => Role::query()->orderBy('name')->get(),
            'modules' => Permissions::modules(),
            'editable' => auth()->user()->hasRole(Roles::SUPER_ADMIN),
        ])->layout('components.layouts.app');
    }
}
