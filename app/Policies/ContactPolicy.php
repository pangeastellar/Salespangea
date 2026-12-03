<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Support\Roles;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('contacts.view') && $contact->account && $user->can('view', $contact->account);
    }

    public function create(User $user): bool
    {
        return $user->can('contacts.create');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('contacts.edit') && $contact->account && $user->can('view', $contact->account);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->hasRole(Roles::SUPER_ADMIN) && $contact->account && $user->can('view', $contact->account);
    }
}
