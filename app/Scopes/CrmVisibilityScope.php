<?php

namespace App\Scopes;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Agent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class CrmVisibilityScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            $builder->whereRaw('0 = 1');

            return;
        }

        $catalog = $model instanceof Agent || $model instanceof Property;
        if ($catalog) {
            if (! $user->canSeeAllAgentsAndProperties() && ! $user->canAccessAllUnits()) {
                $builder->where($model->getTable().'.business_unit_id', $user->business_unit_id);
            }
        } elseif (! $user->canAccessAllUnits()) {
            $builder->where($model->getTable().'.business_unit_id', $user->business_unit_id);
        }

        if ($user->seesOnlyOwnedRecords() && ! $catalog) {
            $this->limitOwned($builder, $model, $user);
        } elseif ($user->seesOnlyOwnLeadsAndOpportunities() && ($model instanceof Lead || $model instanceof Opportunity)) {
            $builder->where($model->getTable().'.owner_id', $user->id);
        }

        if ($model instanceof Opportunity && $user->seesFinanceStagesOnly()) {
            $builder->whereHas('stage', fn (Builder $query) => $query->where('is_finance_visible', true));
        }
    }

    private function limitOwned(Builder $builder, Model $model, User $user): void
    {
        $table = $model->getTable();

        if ($model instanceof Activity) {
            $builder->where(function (Builder $query) use ($user) {
                $query->where('assigned_to', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhereHas('lead', fn (Builder $lead) => $lead->where('owner_id', $user->id))
                    ->orWhereHas('opportunity', fn (Builder $opportunity) => $opportunity->where('owner_id', $user->id));
            });

            return;
        }

        if ($model instanceof Contact) {
            $builder->whereHas('account', fn (Builder $account) => $account->where('owner_id', $user->id));

            return;
        }

        if ($model instanceof Document) {
            return;
        }

        if ($model instanceof Account || $model->isFillable('owner_id')) {
            $builder->where($table.'.owner_id', $user->id);
        }
    }
}
