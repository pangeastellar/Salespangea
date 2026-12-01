<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpportunityService
{
    public function persist(User $actor, array $data, ?Opportunity $opportunity = null): Opportunity
    {
        return DB::transaction(function () use ($actor, $data, $opportunity) {
            $account = Account::query()->findOrFail($data['account_id']);
            $businessUnitId = (int) $account->business_unit_id;
            if (! $actor->canAccessAllUnits() && (int) $actor->business_unit_id !== $businessUnitId) {
                abort(404);
            }

            $stage = OpportunityStage::query()->whereKey($data['opportunity_stage_id'])->where('is_active', true)->first();
            if (! $stage) {
                throw ValidationException::withMessages(['opportunity.opportunity_stage_id' => 'Choose an active stage.']);
            }

            $lostReason = trim((string) ($data['lost_reason'] ?? ''));
            if ($stage->is_lost && $lostReason === '') {
                throw ValidationException::withMessages(['opportunity.lost_reason' => 'A reason is required when an opportunity is lost.']);
            }

            $ownerId = $actor->seesOnlyOwnedRecords()
                ? $actor->id
                : (int) ($data['owner_id'] ?: ($opportunity->owner_id ?? $actor->id));

            if (! $actor->seesOnlyOwnedRecords() && $opportunity && (int) $ownerId !== (int) $opportunity->owner_id && ! $actor->can('opportunities.assign')) {
                $ownerId = (int) $opportunity->owner_id;
            }

            $owner = User::query()->find($ownerId);
            $payload = [
                'name' => trim((string) $data['name']),
                'business_unit_id' => $businessUnitId,
                'account_id' => $account->id,
                'contact_id' => $data['contact_id'] ?: null,
                'lead_id' => $opportunity->lead_id ?? ($data['lead_id'] ?? null),
                'owner_id' => $ownerId,
                'sales_manager_id' => $data['sales_manager_id'] ?: ($owner?->manager_id),
                'type' => $this->nullString($data['type'] ?? null),
                'product' => $this->nullString($data['product'] ?? null),
                'deal_value' => $data['deal_value'] === '' || $data['deal_value'] === null ? 0 : $data['deal_value'],
                'expected_investment' => $data['expected_investment'] === '' || $data['expected_investment'] === null ? null : $data['expected_investment'],
                'probability' => max(0, min(100, (int) ($data['probability'] ?? 10))),
                'expected_close_date' => $data['expected_close_date'] ?: null,
                'opportunity_stage_id' => $stage->id,
                'source' => $this->nullString($data['source'] ?? null),
                'description' => $this->nullString($data['description'] ?? null),
                'lost_reason' => $stage->is_lost ? $lostReason : null,
                'updated_by' => $actor->id,
            ];

            if ($opportunity) {
                $opportunity->update($payload);

                return $opportunity->refresh();
            }

            $payload['created_by'] = $actor->id;

            return Opportunity::query()->create($payload);
        });
    }

    public function moveStage(User $actor, Opportunity $opportunity, int $stageId, ?string $lostReason = null): Opportunity
    {
        abort_unless($actor->can('update', $opportunity), 403);

        return $this->persist($actor, [
            'name' => $opportunity->name,
            'account_id' => $opportunity->account_id,
            'contact_id' => $opportunity->contact_id,
            'owner_id' => $opportunity->owner_id,
            'sales_manager_id' => $opportunity->sales_manager_id,
            'type' => $opportunity->type,
            'product' => $opportunity->product,
            'deal_value' => $opportunity->deal_value,
            'expected_investment' => $opportunity->expected_investment,
            'probability' => $opportunity->probability,
            'expected_close_date' => optional($opportunity->expected_close_date)->toDateString(),
            'opportunity_stage_id' => $stageId,
            'source' => $opportunity->source,
            'description' => $opportunity->description,
            'lost_reason' => $lostReason ?? $opportunity->lost_reason,
        ], $opportunity);
    }

    private function nullString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
