<?php

namespace App\Models\Concerns;

use App\Models\Audit;
use App\Models\LeadStage;
use App\Models\OpportunityStage;
use App\Models\OwnershipHistory;
use App\Models\StatusHistory;
use App\Models\User;
use App\Scopes\CrmVisibilityScope;
use App\Services\ReferenceNumberService;
use Illuminate\Database\Eloquent\Model;

trait InteractsWithCrm
{
    /** @var array<int, array<string, array{old: mixed, new: mixed}>> */
    protected static array $pendingAudits = [];

    public static function bootInteractsWithCrm(): void
    {
        static::addGlobalScope(new CrmVisibilityScope);

        static::creating(function (Model $model): void {
            $user = auth()->user();

            if ($user instanceof User && ! $user->canAccessAllUnits()) {
                $model->setAttribute('business_unit_id', $user->business_unit_id);
            }

            if (blank($model->getAttribute('reference')) && method_exists($model, 'referenceType') && $model->getAttribute('business_unit_id')) {
                $model->setAttribute('reference', app(ReferenceNumberService::class)->next(
                    (int) $model->getAttribute('business_unit_id'),
                    $model->referenceType(),
                ));
            }

            if (blank($model->getAttribute('created_by')) && $user instanceof User && $model->isFillable('created_by')) {
                $model->setAttribute('created_by', $user->id);
            }
        });

        static::created(function (Model $model): void {
            static::writeStatus($model, null, static::statusLabel($model));
            if ($model->getAttribute('owner_id')) {
                static::writeOwnership($model, null, (int) $model->getAttribute('owner_id'));
            }
        });

        static::updating(function (Model $model): void {
            $user = auth()->user();

            if ($user instanceof User) {
                if ($model->isFillable('updated_by')) {
                    $model->setAttribute('updated_by', $user->id);
                }

                if (! $user->canAccessAllUnits() && $model->isDirty('business_unit_id')) {
                    $model->setAttribute('business_unit_id', $model->getOriginal('business_unit_id'));
                }
            }

            $changes = [];
            foreach (collect($model->getDirty())->except(['updated_at', 'updated_by']) as $key => $new) {
                $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $new];
            }

            static::$pendingAudits[spl_object_id($model)] = $changes;
        });

        static::updated(function (Model $model): void {
            $id = spl_object_id($model);
            $changes = static::$pendingAudits[$id] ?? [];
            unset(static::$pendingAudits[$id]);

            if ($changes === []) {
                return;
            }

            Audit::query()->create([
                'auditable_type' => $model::class,
                'auditable_id' => $model->getKey(),
                'user_id' => auth()->id(),
                'event' => 'updated',
                'changes' => $changes,
            ]);

            if (isset($changes['lead_stage_id']) || isset($changes['opportunity_stage_id'])) {
                $fromId = $changes['lead_stage_id']['old'] ?? $changes['opportunity_stage_id']['old'] ?? null;
                static::writeStatus($model, static::statusName($model, $fromId), static::statusLabel($model));
            }

            if (isset($changes['owner_id'])) {
                static::writeOwnership(
                    $model,
                    $changes['owner_id']['old'] ? (int) $changes['owner_id']['old'] : null,
                    $changes['owner_id']['new'] ? (int) $changes['owner_id']['new'] : null,
                );
            }
        });
    }

    protected static function writeStatus(Model $model, ?string $from, ?string $to): void
    {
        if ($to === null) {
            return;
        }

        StatusHistory::query()->create([
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => auth()->id(),
        ]);
    }

    protected static function writeOwnership(Model $model, ?int $from, ?int $to): void
    {
        OwnershipHistory::query()->create([
            'subject_type' => $model::class,
            'subject_id' => $model->getKey(),
            'from_user_id' => $from,
            'to_user_id' => $to,
            'assigned_by' => auth()->id(),
        ]);
    }

    protected static function statusLabel(Model $model): ?string
    {
        if ($model->getAttribute('lead_stage_id')) {
            return LeadStage::query()->whereKey($model->getAttribute('lead_stage_id'))->value('name');
        }

        if ($model->getAttribute('opportunity_stage_id')) {
            return OpportunityStage::query()->whereKey($model->getAttribute('opportunity_stage_id'))->value('name');
        }

        return null;
    }

    protected static function statusName(Model $model, mixed $id): ?string
    {
        if (! $id) {
            return null;
        }

        if ($model->isFillable('lead_stage_id')) {
            return LeadStage::query()->whereKey($id)->value('name');
        }

        return OpportunityStage::query()->whereKey($id)->value('name');
    }
}
