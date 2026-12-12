<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\User;
use App\Support\Normalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadConversionService
{
    public function __construct(
        private AccountService $accounts,
        private CustomFieldService $customFields,
    ) {}

    public function convert(User $actor, Lead $lead, array $input): Opportunity
    {
        abort_unless($actor->can('view', $lead), 403);
        abort_unless($actor->can('opportunities.create'), 403);

        if ($lead->converted_at) {
            throw ValidationException::withMessages(['convert' => 'This lead has already been converted.']);
        }

        return DB::transaction(function () use ($actor, $lead, $input) {
            $locked = Lead::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();
            if ($locked->converted_at) {
                throw ValidationException::withMessages(['convert' => 'This lead has already been converted.']);
            }

            $account = $this->resolveAccount($actor, $locked, $input);
            $contact = $this->resolveContact($actor, $locked, $account, $input);
            $stageId = OpportunityStage::query()->where('slug', 'qualification')->value('id');
            $ownerId = $actor->seesOnlyOwnedRecords() ? $actor->id : (int) ($locked->owner_id ?: $actor->id);

            $opportunity = Opportunity::query()->create([
                'name' => trim((string) $input['name']),
                'business_unit_id' => $locked->business_unit_id,
                'account_id' => $account->id,
                'contact_id' => $contact->id,
                'lead_id' => $locked->id,
                'owner_id' => $ownerId,
                'sales_manager_id' => User::query()->whereKey($ownerId)->value('manager_id'),
                'type' => $input['type'] ?? null,
                'product' => $input['product'] ?? $locked->interested_brand,
                'deal_value' => ($input['deal_value'] ?? null) === '' || ($input['deal_value'] ?? null) === null ? 0 : $input['deal_value'],
                'expected_investment' => $locked->expected_investment,
                'probability' => max(0, min(100, (int) ($input['probability'] ?? 10))),
                'expected_close_date' => ($input['expected_close_date'] ?? null) ?: null,
                'opportunity_stage_id' => $stageId,
                'source' => $locked->source?->name,
                'description' => $locked->description,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->markLeadConverted($locked, $actor, $account, $contact, $opportunity);

            return $opportunity->refresh();
        });
    }

    private function resolveAccount(User $actor, Lead $lead, array $input): Account
    {
        if (! empty($input['account_id'])) {
            $account = Account::query()->findOrFail($input['account_id']);
            if ((int) $account->business_unit_id !== (int) $lead->business_unit_id) {
                abort(404);
            }

            return $account;
        }

        $existing = $this->accounts->findDuplicate(
            (int) $lead->business_unit_id,
            $lead->email,
            $lead->mobile,
            null,
            'convert',
        );
        if ($existing) {
            return $existing;
        }

        $name = trim((string) ($input['account_name'] ?? ''));
        if ($name === '') {
            $name = $lead->company_name ?: $lead->full_name;
        }

        return Account::query()->create([
            'business_unit_id' => $lead->business_unit_id,
            'owner_id' => $actor->seesOnlyOwnedRecords() ? $actor->id : ($lead->owner_id ?: $actor->id),
            'name' => $name,
            'company_name' => $lead->company_name,
            'email' => Normalizer::email($lead->email),
            'mobile' => Normalizer::phone($lead->mobile),
            'alternate_mobile' => Normalizer::phone($lead->alternate_mobile),
            'address' => $lead->address,
            'city' => $lead->city,
            'state' => $lead->state,
            'country' => $lead->country,
            'industry_id' => $lead->industry_id,
            'description' => $lead->description,
            'created_by' => $actor->id,
        ]);
    }

    private function resolveContact(User $actor, Lead $lead, Account $account, array $input): Contact
    {
        if (! empty($input['contact_id'])) {
            $contact = Contact::query()->where('account_id', $account->id)->findOrFail($input['contact_id']);

            return $contact;
        }

        $email = Normalizer::email($lead->email);
        $mobile = Normalizer::phone($lead->mobile);
        $existing = $account->contacts()
            ->where(function ($query) use ($email, $mobile) {
                if ($email !== null) {
                    $query->orWhere('email', $email);
                }
                if ($mobile !== null) {
                    $query->orWhere('mobile', $mobile);
                }
            })
            ->first();
        if ($existing) {
            return $existing;
        }

        $contact = $account->contacts()->create([
            'business_unit_id' => $account->business_unit_id,
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'email' => $email,
            'mobile' => $mobile,
            'is_primary' => $account->contacts()->count() === 0,
        ]);

        if ($contact->is_primary) {
            $account->update(['primary_contact_id' => $contact->id]);
        }

        return $contact;
    }

    private function markLeadConverted(Lead $lead, User $actor, Account $account, Contact $contact, Opportunity $opportunity): void
    {
        $stage = LeadStage::query()->where('slug', 'converted')->first()
            ?? LeadStage::query()->where('is_converted', true)->first();
        if (! $stage) {
            throw ValidationException::withMessages(['convert' => 'The converted stage is not available.']);
        }
        if (! $stage->is_active) {
            $stage->update(['is_active' => true, 'is_converted' => true]);
        }

        $lead->lead_stage_id = $stage->id;
        $lead->converted_at = now();
        $lead->converted_by = $actor->id;
        $lead->account_id = $account->id;
        $lead->contact_id = $contact->id;
        $lead->opportunity_id = $opportunity->id;
        $lead->updated_by = $actor->id;
        $lead->save();
        $lead->refresh()->load('stage');

        if ($lead->stage?->slug !== 'converted' && ! $lead->stage?->is_converted) {
            Lead::withoutGlobalScopes()->whereKey($lead->id)->update([
                'lead_stage_id' => $stage->id,
                'converted_at' => $lead->converted_at,
                'converted_by' => $actor->id,
                'account_id' => $account->id,
                'contact_id' => $contact->id,
                'opportunity_id' => $opportunity->id,
                'updated_by' => $actor->id,
            ]);
            $lead->refresh();
        }

        if (! $lead->converted_at || ((int) $lead->lead_stage_id !== (int) $stage->id)) {
            throw ValidationException::withMessages(['convert' => 'The lead could not be moved to the Converted stage.']);
        }
    }
}
