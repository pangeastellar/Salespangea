<?php

namespace App\Livewire\Opportunities;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\OpportunityService;
use Livewire\Component;

class Form extends Component
{
    use DeletesAsSuperAdmin;

    public ?int $opportunityId = null;

    public array $opportunity = [];

    public array $custom = [];

    public function mount($record = null): void
    {
        $record = $record ? Opportunity::query()->findOrFail($record instanceof Opportunity ? $record->id : $record) : null;
        $this->opportunityId = $record?->id;
        $actor = auth()->user();

        if ($record) {
            abort_unless($actor->can('update', $record), 403);
            $this->opportunity = [
                'name' => $record->name, 'account_id' => $record->account_id, 'contact_id' => $record->contact_id,
                'owner_id' => $record->owner_id, 'sales_manager_id' => $record->sales_manager_id, 'type' => $record->type,
                'product' => $record->product, 'deal_value' => $record->deal_value, 'expected_investment' => $record->expected_investment,
                'probability' => $record->probability, 'expected_close_date' => optional($record->expected_close_date)->toDateString(),
                'opportunity_stage_id' => $record->opportunity_stage_id, 'source' => $record->source,
                'description' => $record->description, 'lost_reason' => $record->lost_reason,
            ];
            $this->custom = app(CustomFieldService::class)->valuesFor($record);
        } else {
            abort_unless($actor->can('opportunities.create'), 403);
            $this->opportunity = [
                'name' => '', 'account_id' => '', 'contact_id' => '', 'owner_id' => $actor->id, 'sales_manager_id' => $actor->manager_id,
                'type' => '', 'product' => '', 'deal_value' => '', 'expected_investment' => '', 'probability' => 10,
                'expected_close_date' => '', 'opportunity_stage_id' => OpportunityStage::query()->where('slug', 'qualification')->value('id'),
                'source' => '', 'description' => '', 'lost_reason' => '',
            ];
        }
    }

    public function save(OpportunityService $opportunities, CustomFieldService $fields)
    {
        $this->validate([
            'opportunity.name' => 'required|string|max:255',
            'opportunity.account_id' => 'required',
            'opportunity.opportunity_stage_id' => 'required',
            'opportunity.deal_value' => 'nullable|numeric|min:0',
            'opportunity.probability' => 'required|integer|min:0|max:100',
        ]);
        $record = $this->opportunityId ? Opportunity::query()->findOrFail($this->opportunityId) : null;
        $saved = $opportunities->persist(auth()->user(), $this->opportunity, $record);
        $fields->sync($saved, 'opportunity', $this->custom);
        session()->flash('status', 'Opportunity saved.');

        return redirect()->route('opportunities.show', $saved);
    }

    public function deleteEntry()
    {
        $opportunity = Opportunity::query()->findOrFail($this->opportunityId);
        if (! $this->deleteModel($opportunity)) {
            return null;
        }
        session()->flash('status', 'Opportunity removed.');

        return redirect()->route('opportunities.index');
    }

    public function render()
    {
        $accountId = $this->opportunity['account_id'] ?? null;

        return view('livewire.opportunities.form', [
            'accounts' => Account::query()->orderBy('name')->get(),
            'contacts' => $accountId ? Contact::query()->where('account_id', $accountId)->orderBy('first_name')->get() : collect(),
            'stages' => OpportunityStage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => User::query()->where('is_active', true)
                ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
                ->orderBy('name')->get(),
            'definitions' => app(CustomFieldService::class)->definitions('opportunity'),
            'lockedOwner' => ! auth()->user()->can('opportunities.assign'),
        ])->layout('components.layouts.app');
    }
}
