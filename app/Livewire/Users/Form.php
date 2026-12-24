<?php

namespace App\Livewire\Users;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\UserAdminService;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use DeletesAsSuperAdmin;

    public ?int $userId = null;

    public array $user = [];

    /**
     * Extra permission names granted beyond the user's role.
     *
     * @var list<string>
     */
    public array $extraPermissions = [];

    public ?string $statusMessage = null;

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
        [$firstName, $lastName] = $record ? $record->nameParts() : ['', ''];
        $this->user = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $record->email ?? '',
            'phone' => $record->phone ?? '',
            'business_unit_id' => $record->business_unit_id ?? $actor->business_unit_id,
            'manager_id' => $record->manager_id ?? '',
            'role' => $record?->roles->first()?->name ?? Roles::SALES_EXECUTIVE,
            'is_active' => $record->is_active ?? true,
        ];
        $this->extraPermissions = $record
            ? $record->getDirectPermissions()->pluck('name')->values()->all()
            : [];
    }

    public function save(UserAdminService $admins)
    {
        $data = array_merge([], $this->user);
        $data['phone'] = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;

        try {
            Validator::make($data, [
                'first_name' => 'required|string|max:100',
                'last_name' => 'nullable|string|max:100',
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
                'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($this->userId)],
                'role' => 'required',
            ], [
                'email.unique' => 'A user with this email already exists.',
                'phone.unique' => 'A user with this phone number already exists.',
            ])->validate();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())->mapWithKeys(fn (array $messages, string $key) => ['user.'.$key => $messages])->all()
            );
        }

        $record = $this->userId ? User::query()->findOrFail($this->userId) : null;
        $created = $this->userId === null;
        try {
            $admins->save(auth()->user(), array_merge($data, [
                'permissions' => $this->extraPermissionNames(),
            ]), $record);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())->mapWithKeys(function (array $messages, string $key) {
                    return [str_starts_with($key, 'user.') ? $key : 'user.'.$key => $messages];
                })->all()
            );
        }
        session()->flash('status', $created ? 'User saved. Login details were emailed.' : 'User saved.');

        return redirect()->route('users.index');
    }

    public function toggleExtraPermission(string $permission): void
    {
        if (! in_array($permission, Permissions::all(), true)) {
            return;
        }

        if (in_array($permission, $this->extraPermissions, true)) {
            $this->extraPermissions = array_values(array_diff($this->extraPermissions, [$permission]));

            return;
        }

        $this->extraPermissions[] = $permission;
    }

    /**
     * @return list<string>
     */
    private function extraPermissionNames(): array
    {
        return collect($this->extraPermissions)
            ->filter(fn ($value) => is_string($value) && str_contains($value, '.'))
            ->intersect(Permissions::all())
            ->unique()
            ->values()
            ->all();
    }

    public function sendPasswordReset(UserAdminService $admins): void
    {
        $user = User::query()->findOrFail($this->userId);
        $admins->sendPasswordReset(auth()->user(), $user);
        $this->statusMessage = 'Password reset email sent to '.$user->email.'.';
        session()->flash('status', $this->statusMessage);
    }

    public function deleteEntry(UserAdminService $admins)
    {
        $user = User::query()->findOrFail($this->userId);
        $this->ensureSuperAdmin();
        try {
            $admins->delete(auth()->user(), $user);
        } catch (ValidationException $exception) {
            $this->deletionBlocked($exception);

            return null;
        } catch (QueryException) {
            session()->flash('status', 'This entry is still linked to other records and was not deleted.');

            return null;
        }
        session()->flash('status', 'User removed.');

        return redirect()->route('users.index');
    }

    /**
     * @return Collection<int, User>
     */
    private function managerOptions(User $actor)
    {
        $currentId = (int) ($this->user['manager_id'] ?? 0);

        $managerIds = User::query()
            ->where('is_active', true)
            ->when($this->userId, fn ($query) => $query->whereKeyNot($this->userId))
            ->when(! $actor->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', $actor->business_unit_id))
            ->role(Roles::selectableManagers())
            ->pluck('id');

        if ($currentId && $currentId !== (int) $this->userId) {
            $managerIds->push($currentId);
        }

        return User::query()->whereKey($managerIds->unique()->filter())->orderBy('name')->get();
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
            'managers' => $this->managerOptions($actor),
            'modules' => Permissions::modules(),
            'rolePermissions' => Permissions::forRole((string) ($this->user['role'] ?? '')),
        ])->layout('components.layouts.app');
    }
}
