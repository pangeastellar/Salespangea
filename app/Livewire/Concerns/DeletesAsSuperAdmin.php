<?php

namespace App\Livewire\Concerns;

use App\Support\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

trait DeletesAsSuperAdmin
{
    protected function ensureSuperAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole(Roles::SUPER_ADMIN), 403);
    }

    protected function deleteModel(Model $model): bool
    {
        $this->ensureSuperAdmin();
        $this->authorize('delete', $model);

        try {
            $model->delete();
        } catch (QueryException) {
            session()->flash('status', 'This entry is still linked to other records and was not deleted.');

            return false;
        }

        return true;
    }

    protected function deletionBlocked(ValidationException $exception): void
    {
        session()->flash('status', collect($exception->errors())->flatten()->first() ?: 'This entry was not deleted.');
    }
}
