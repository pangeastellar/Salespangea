<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if (! $user->canAccessAllUnits() && (int) $document->business_unit_id !== (int) $user->business_unit_id) {
            return false;
        }

        $parentClass = $document->documentable_type;
        $parent = $parentClass::query()->find($document->documentable_id);

        return $parent !== null && $user->can('view', $parent);
    }

    public function create(User $user): bool
    {
        return $user->can('leads.edit') || $user->can('opportunities.edit') || $user->can('accounts.edit') || $user->can('properties.edit');
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->view($user, $document) && ($user->can('leads.edit') || $user->can('opportunities.edit') || $user->can('properties.edit'));
    }
}
