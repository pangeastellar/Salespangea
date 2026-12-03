<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;
use App\Support\Roles;

class AccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('accounts.view');
    }

    public function view(User $user, Account $account): bool
    {
        return $user->can('accounts.view') && $this->visible($user, $account);
    }

    public function create(User $user): bool
    {
        return $user->can('accounts.create');
    }

    public function update(User $user, Account $account): bool
    {
        return $user->can('accounts.edit') && $this->visible($user, $account);
    }

    public function delete(User $user, Account $account): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $this->visible($user, $account);
    }

    private function visible(User $user, Account $account): bool
    {
        if (! $user->canAccessAllUnits() && (int) $account->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        if ($user->seesOnlyOwnedRecords()) {
            return (int) $account->owner_id === (int) $user->id;
        }

        return true;
    }
}
