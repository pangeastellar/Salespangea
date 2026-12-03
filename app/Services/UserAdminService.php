<?php

namespace App\Services;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserAdminService
{
    public function save(User $actor, array $data, ?User $user = null): User
    {
        abort_unless($actor->can($user ? 'users.edit' : 'users.create'), 403);

        if ($user && ! $actor->canAccessAllUnits() && (int) $user->business_unit_id !== (int) $actor->business_unit_id) {
            abort(404);
        }
        if ($user?->hasRole(Roles::SUPER_ADMIN) && ! $actor->hasRole(Roles::SUPER_ADMIN)) {
            abort(403);
        }

        $role = Role::findByName($data['role']);
        $this->assertCanAssign($actor, $role);

        $businessUnitId = $data['business_unit_id'] ?: null;
        if (in_array($role->name, Roles::crossUnit(), true)) {
            $businessUnitId = null;
        } elseif (! $actor->canAccessAllUnits()) {
            $businessUnitId = $actor->business_unit_id;
        }

        if (! in_array($role->name, Roles::crossUnit(), true) && ! $businessUnitId) {
            throw ValidationException::withMessages(['user.business_unit_id' => 'Choose a business unit for this user.']);
        }

        $active = (bool) ($data['is_active'] ?? true);
        if ($user?->isLastActiveSuperAdmin() && (! $active || $role->name !== Roles::SUPER_ADMIN)) {
            throw ValidationException::withMessages([
                'user.role' => 'The last active Super Admin cannot be deactivated or reassigned.',
            ]);
        }

        $direct = $this->permissionNames($data['permissions'] ?? []);
        if (! $actor->hasRole(Roles::SUPER_ADMIN)) {
            $direct = $direct->intersect($actor->getAllPermissions()->pluck('name'));
        }

        $payload = [
            'name' => trim((string) $data['name']),
            'email' => mb_strtolower(trim((string) $data['email'])),
            'phone' => $data['phone'] ?: null,
            'business_unit_id' => $businessUnitId,
            'manager_id' => $data['manager_id'] ?: null,
            'is_active' => $active,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        } elseif (! $user) {
            throw ValidationException::withMessages(['user.password' => 'A password is required.']);
        }

        if ($user) {
            $user->update($payload);
        } else {
            $user = User::query()->create($payload);
        }

        $user->syncRoles([$role->name]);
        $user->syncPermissions($direct->all());

        return $user->refresh();
    }

    public function deactivate(User $actor, User $user): void
    {
        abort_unless($actor->can('users.delete') || $actor->can('users.edit'), 403);
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate your own account.']);
        }
        if ($user->isLastActiveSuperAdmin()) {
            throw ValidationException::withMessages(['user' => 'The last active Super Admin cannot be deactivated.']);
        }
        if (! $actor->canAccessAllUnits() && (int) $user->business_unit_id !== (int) $actor->business_unit_id) {
            abort(404);
        }
        if ($user->hasRole(Roles::SUPER_ADMIN) && ! $actor->hasRole(Roles::SUPER_ADMIN)) {
            abort(403);
        }

        $user->update(['is_active' => false]);
    }

    public function delete(User $actor, User $user): void
    {
        abort_unless($actor->hasRole(Roles::SUPER_ADMIN), 403);
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }
        if ($user->isLastActiveSuperAdmin()) {
            throw ValidationException::withMessages(['user' => 'The last active Super Admin cannot be deleted.']);
        }

        $user->delete();
    }

    private function permissionNames(array $permissions): Collection
    {
        $names = collect();

        foreach ($permissions as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $action => $enabled) {
                    if ($enabled) {
                        $names->push($key.'.'.$action);
                    }
                }

                continue;
            }

            if ($value) {
                $names->push((string) $key);
            }
        }

        return $names->values();
    }

    private function assertCanAssign(User $actor, Role $role): void
    {
        if ($actor->hasRole(Roles::SUPER_ADMIN)) {
            return;
        }

        if (in_array($role->name, [Roles::SUPER_ADMIN, Roles::MANAGEMENT], true)) {
            abort(403);
        }

        $actorPermissions = $actor->getAllPermissions()->pluck('name');
        $required = $role->permissions->pluck('name');
        if ($required->diff($actorPermissions)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'user.role' => 'You can only assign a role whose permissions you already hold.',
            ]);
        }
    }
}
