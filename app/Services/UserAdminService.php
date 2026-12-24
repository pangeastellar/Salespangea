<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccountCreated;
use App\Notifications\PasswordResetLink;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserAdminService
{
    public function save(User $actor, array $data, ?User $user = null): User
    {
        $this->assertCanManage($actor, $user, $user ? 'users.edit' : 'users.create');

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
        if (! $actor->hasRole(Roles::SUPER_ADMIN) && ! $actor->can('users.manage')) {
            $direct = $direct->intersect($actor->getAllPermissions()->pluck('name'));
        }

        [$firstName, $lastName] = $this->splitName($data);
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;

        validator([
            'email' => $email,
            'phone' => $phone,
        ], [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user?->id)],
        ], [
            'email.unique' => 'A user with this email already exists.',
            'phone.unique' => 'A user with this phone number already exists.',
        ])->validate();

        $payload = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => trim($firstName.' '.$lastName),
            'email' => $email,
            'phone' => $phone,
            'business_unit_id' => $businessUnitId,
            'manager_id' => $data['manager_id'] ?: null,
            'is_active' => $active,
        ];

        $plainPassword = null;
        $created = $user === null;
        if (! empty($data['password'])) {
            $plainPassword = (string) $data['password'];
            $payload['password'] = $plainPassword;
        } elseif (! $user) {
            $plainPassword = Str::password(12);
            $payload['password'] = $plainPassword;
        }

        if ($user) {
            $user->update($payload);
        } else {
            $user = User::query()->create($payload);
        }

        $user->syncRoles([$role->name]);
        $user->syncPermissions($direct->all());
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh();

        if ($created && $plainPassword) {
            $this->sendCredentials($user, $plainPassword, false);
        }

        return $user;
    }

    public function sendPasswordReset(User $actor, User $user): void
    {
        $this->assertCanManage($actor, $user, 'users.edit');

        app(MailSettingService::class)->apply();
        $user->notify(new PasswordResetLink);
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

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string}
     */
    private function splitName(array $data): array
    {
        $first = trim((string) ($data['first_name'] ?? ''));
        $last = trim((string) ($data['last_name'] ?? ''));

        if ($first === '' && filled($data['name'] ?? null)) {
            $parts = preg_split('/\s+/', trim((string) $data['name']), 2) ?: [];
            $first = $parts[0] ?? '';
            $last = $parts[1] ?? '';
        }

        if ($first === '') {
            throw ValidationException::withMessages(['user.first_name' => 'Enter a first name.']);
        }

        return [$first, $last];
    }

    private function permissionNames(array $permissions): Collection
    {
        $names = collect();

        foreach ($permissions as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $action => $enabled) {
                    if (is_string($enabled) && is_int($action) && str_contains($enabled, '.')) {
                        $names->push($enabled);

                        continue;
                    }
                    if ($this->permissionEnabled($enabled)) {
                        $names->push($key.'.'.$action);
                    }
                }

                continue;
            }

            if (is_int($key) && is_string($value) && str_contains($value, '.')) {
                $names->push($value);

                continue;
            }

            if ($this->permissionEnabled($value)) {
                $names->push((string) $key);
            }
        }

        return $names->intersect(Permissions::all())->unique()->values();
    }

    private function permissionEnabled(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) || $value === 1 || $value === '1' || $value === 'on';
    }

    private function sendCredentials(User $user, string $plainPassword, bool $resent): void
    {
        app(MailSettingService::class)->apply();
        $user->notify(new AccountCreated($plainPassword, $resent));
    }

    private function assertCanManage(User $actor, ?User $user, string $ability): void
    {
        abort_unless($actor->can($ability), 403);

        if ($user && ! $actor->canAccessAllUnits() && (int) $user->business_unit_id !== (int) $actor->business_unit_id) {
            abort(404);
        }
        if ($user?->hasRole(Roles::SUPER_ADMIN) && ! $actor->hasRole(Roles::SUPER_ADMIN)) {
            abort(403);
        }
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
