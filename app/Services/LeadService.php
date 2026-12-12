<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\MetaCampaign;
use App\Models\User;
use App\Support\Normalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadService
{
    public function __construct(private DuplicateLeadDetector $duplicates) {}

    public function persist(User $actor, array $data, ?Lead $lead = null, bool $confirmDuplicate = false): Lead
    {
        return DB::transaction(function () use ($actor, $data, $lead, $confirmDuplicate) {
            $email = Normalizer::email($data['email'] ?? null);
            $mobile = Normalizer::phone($data['mobile'] ?? null);

            if ($email === null && $mobile === null) {
                throw ValidationException::withMessages([
                    'lead.email' => 'Enter an email address or a mobile number.',
                ]);
            }

            $businessUnitId = (int) ($data['business_unit_id'] ?? 0);
            if (! $actor->canAccessAllUnits()) {
                $businessUnitId = (int) $actor->business_unit_id;
            }

            $duplicate = $this->duplicates->find($businessUnitId, $email, $mobile, $lead?->id);
            if ($duplicate && ! $confirmDuplicate) {
                throw ValidationException::withMessages([
                    'lead.email' => 'Possible duplicate of '.$duplicate->reference.'. Confirm to save it anyway.',
                ]);
            }
            if ($duplicate && $confirmDuplicate && ! $actor->can('leads.manage')) {
                throw ValidationException::withMessages([
                    'lead.email' => 'You do not have permission to save a duplicate lead.',
                ]);
            }

            $convertedStage = LeadStage::query()->where('slug', 'converted')->where('is_active', true)->first();
            if ($lead?->converted_at) {
                if (! $convertedStage) {
                    throw ValidationException::withMessages(['lead.lead_stage_id' => 'The converted stage is not available.']);
                }
                $stage = $convertedStage;
            } else {
                $stage = LeadStage::query()->whereKey($data['lead_stage_id'] ?? null)->first();
                if (! $stage || ! $stage->is_active) {
                    throw ValidationException::withMessages(['lead.lead_stage_id' => 'Choose an active lead stage.']);
                }
                if ($stage->is_converted) {
                    throw ValidationException::withMessages([
                        'lead.lead_stage_id' => 'Use lead conversion to mark a lead as converted.',
                    ]);
                }
            }

            $ownerId = $this->ownerId($actor, $lead, isset($data['owner_id']) ? (int) $data['owner_id'] : null, $businessUnitId);

            $payload = [
                'business_unit_id' => $businessUnitId,
                'owner_id' => $ownerId,
                'first_name' => trim((string) ($data['first_name'] ?? '')),
                'last_name' => $this->nullableString($data['last_name'] ?? null),
                'company_name' => $this->nullableString($data['company_name'] ?? null),
                'email' => $email,
                'mobile' => $mobile,
                'alternate_mobile' => Normalizer::phone($data['alternate_mobile'] ?? null),
                'country' => $this->nullableString($data['country'] ?? null),
                'state' => $this->nullableString($data['state'] ?? null),
                'city' => $this->nullableString($data['city'] ?? null),
                'job_title' => $this->nullableString($data['job_title'] ?? null),
                'address' => $this->nullableString($data['address'] ?? null),
                'lead_source_id' => ($data['lead_source_id'] ?? null) ?: null,
                'lead_campaign' => $this->nullableString($data['lead_campaign'] ?? null),
                'lead_stage_id' => $stage->id,
                'priority' => $data['priority'] ?? 'medium',
                'industry_id' => ($data['industry_id'] ?? null) ?: null,
                'interested_brand' => $this->nullableString($data['interested_brand'] ?? null),
                'expected_investment' => ($data['expected_investment'] ?? null) === '' || ($data['expected_investment'] ?? null) === null ? null : $data['expected_investment'],
                'description' => $this->nullableString($data['description'] ?? null),
                'first_venture' => $this->nullableString($data['first_venture'] ?? null),
                'next_follow_up_date' => ($data['next_follow_up_date'] ?? null) ?: null,
                'updated_by' => $actor->id,
            ];

            if ($lead) {
                $lead->update($payload);

                return $lead->refresh();
            }

            $payload['created_by'] = $actor->id;

            return Lead::query()->create($payload);
        });
    }

    public function bulkAssign(User $actor, array $ids, int $ownerId): int
    {
        abort_unless($actor->can('leads.assign'), 403);

        $owner = User::query()->whereKey($ownerId)->where('is_active', true)->firstOrFail();
        $count = 0;

        foreach (Lead::query()->whereIn('id', $ids)->get() as $lead) {
            if (! $actor->can('assign', $lead)) {
                continue;
            }
            if (! $actor->canAccessAllUnits() && (int) $owner->business_unit_id !== (int) $lead->business_unit_id) {
                continue;
            }
            $lead->update(['owner_id' => $owner->id, 'updated_by' => $actor->id]);
            $count++;
        }

        return $count;
    }

    public function bulkStatus(User $actor, array $ids, int $stageId): int
    {
        abort_unless($actor->can('leads.edit'), 403);
        $stage = LeadStage::query()->whereKey($stageId)->where('is_active', true)->firstOrFail();
        if ($stage->is_converted) {
            throw ValidationException::withMessages(['bulk' => 'Use lead conversion to mark leads as converted.']);
        }

        $count = 0;
        foreach (Lead::query()->whereIn('id', $ids)->whereNull('converted_at')->get() as $lead) {
            if (! $actor->can('update', $lead)) {
                continue;
            }
            $lead->update(['lead_stage_id' => $stage->id, 'updated_by' => $actor->id]);
            $count++;
        }

        return $count;
    }

    /**
     * @param  list<int|string>  $ids
     * @param  array{owner_id?: mixed, source_id?: mixed, business_unit_id?: mixed, campaign_name?: mixed, priority?: mixed, stage_id?: mixed}  $changes
     */
    public function bulkUpdate(User $actor, array $ids, array $changes): int
    {
        $ownerId = $this->optionalId($changes['owner_id'] ?? null);
        $sourceId = $this->optionalId($changes['source_id'] ?? null);
        $unitId = $this->optionalId($changes['business_unit_id'] ?? null);
        $campaignName = $this->nullableString($changes['campaign_name'] ?? null);
        $priority = $this->nullableString($changes['priority'] ?? null);
        $stageId = $this->optionalId($changes['stage_id'] ?? null);

        if ($ownerId !== null && ! $actor->can('leads.assign')) {
            $ownerId = null;
        }
        if ($unitId !== null && ! $actor->canAccessAllUnits()) {
            $unitId = null;
        }
        if (($sourceId !== null || $unitId !== null || $campaignName !== null || $priority !== null || $stageId !== null) && ! $actor->can('leads.edit')) {
            $sourceId = null;
            $unitId = null;
            $campaignName = null;
            $priority = null;
            $stageId = null;
        }

        if ($ownerId === null && $sourceId === null && $unitId === null && $campaignName === null && $priority === null && $stageId === null) {
            throw ValidationException::withMessages(['bulk' => 'Choose at least one field to update.']);
        }

        if ($unitId !== null) {
            abort_unless(BusinessUnit::query()->whereKey($unitId)->where('is_active', true)->exists(), 404);
        }

        $owner = $ownerId ? User::query()->whereKey($ownerId)->where('is_active', true)->first() : null;
        if ($ownerId && ! $owner) {
            throw ValidationException::withMessages(['bulk' => 'Choose an active owner.']);
        }

        $source = $sourceId ? LeadSource::query()->whereKey($sourceId)->where('is_active', true)->first() : null;
        if ($sourceId && ! $source) {
            throw ValidationException::withMessages(['bulk' => 'Choose an active source.']);
        }

        if ($priority !== null && ! in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) {
            throw ValidationException::withMessages(['bulk' => 'Choose a valid priority.']);
        }

        $stage = $stageId ? LeadStage::query()->whereKey($stageId)->where('is_active', true)->first() : null;
        if ($stageId && ! $stage) {
            throw ValidationException::withMessages(['bulk' => 'Choose an active lead stage.']);
        }
        if ($stage?->is_converted) {
            throw ValidationException::withMessages(['bulk' => 'Use lead conversion to mark leads as converted.']);
        }

        $count = 0;

        foreach (Lead::query()->whereIn('id', $ids)->get() as $lead) {
            $canEdit = $actor->can('update', $lead);
            $canAssign = $actor->can('assign', $lead);
            $payload = ['updated_by' => $actor->id];

            if ($unitId !== null && ($canEdit || $canAssign)) {
                $payload['business_unit_id'] = $unitId;
            }

            $targetUnitId = (int) ($payload['business_unit_id'] ?? $lead->business_unit_id);

            if ($owner && $canAssign && (! $owner->business_unit_id || (int) $owner->business_unit_id === $targetUnitId)) {
                $payload['owner_id'] = $owner->id;
            }

            if ($canEdit) {
                if ($source !== null) {
                    $payload['lead_source_id'] = $source->id;
                }
                if ($priority !== null) {
                    $payload['priority'] = $priority;
                }
                if ($campaignName !== null) {
                    $campaign = MetaCampaign::query()
                        ->where('name', $campaignName)
                        ->when($targetUnitId, fn ($query) => $query->where('business_unit_id', $targetUnitId))
                        ->first();
                    $payload['campaign_name'] = $campaignName;
                    $payload['lead_campaign'] = $campaignName;
                    $payload['campaign_external_id'] = $campaign?->external_id;
                }
                if ($stage && ! $lead->converted_at) {
                    $payload['lead_stage_id'] = $stage->id;
                }
            }

            if (count($payload) === 1) {
                continue;
            }

            $lead->update($payload);
            $count++;
        }

        return $count;
    }

    public function archive(User $actor, Lead $lead): void
    {
        abort_unless($actor->can('archive', $lead), 403);
        $lead->update(['archived_at' => now(), 'updated_by' => $actor->id]);
    }

    public function disqualify(User $actor, Lead $lead): Lead
    {
        abort_unless($actor->can('update', $lead), 403);
        if ($lead->converted_at) {
            throw ValidationException::withMessages(['lead' => 'A converted lead cannot be disqualified.']);
        }

        $stage = LeadStage::query()->where('slug', 'disqualified')->where('is_active', true)->first();
        if (! $stage) {
            throw ValidationException::withMessages(['lead' => 'The disqualified stage is not available.']);
        }

        $lead->update(['lead_stage_id' => $stage->id, 'updated_by' => $actor->id]);

        return $lead->refresh();
    }

    public function delete(User $actor, Lead $lead): void
    {
        abort_unless($actor->hasRole('Super Admin'), 403);
        if ($lead->opportunity_id) {
            throw ValidationException::withMessages(['lead' => 'A converted lead with an opportunity cannot be deleted.']);
        }
        $lead->delete();
    }

    private function ownerId(User $actor, ?Lead $lead, ?int $requested, int $businessUnitId): int
    {
        if ($actor->seesOnlyOwnedRecords()) {
            return $actor->id;
        }

        $current = $lead?->owner_id;
        $target = $requested ?: $current;

        if ($lead && $target && (int) $target !== (int) $current && ! $actor->can('leads.assign')) {
            $target = $current;
        }

        $owner = $target
            ? User::query()->whereKey($target)->where('is_active', true)->where('business_unit_id', $businessUnitId)->first()
            : null;

        if ($owner) {
            return $owner->id;
        }

        if ($actor->business_unit_id && (int) $actor->business_unit_id === $businessUnitId) {
            return $actor->id;
        }

        return (int) (User::query()->where('business_unit_id', $businessUnitId)->where('is_active', true)->value('id') ?: $actor->id);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function optionalId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
