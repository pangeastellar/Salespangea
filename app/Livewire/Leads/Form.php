<?php

namespace App\Livewire\Leads;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\BusinessUnit;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\LeadService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Form extends Component
{
    use DeletesAsSuperAdmin;

    public ?int $leadId = null;

    public array $lead = [];

    public array $custom = [];

    public bool $confirmDuplicate = false;

    public function mount($record = null): void
    {
        $actor = auth()->user();
        $record = $record ? Lead::query()->findOrFail($record instanceof Lead ? $record->id : $record) : null;
        $this->leadId = $record?->id;

        if ($record) {
            abort_unless($actor->can('update', $record), 403);
            $this->lead = [
                'first_name' => $record->first_name,
                'last_name' => $record->last_name,
                'company_name' => $record->company_name,
                'email' => $record->email,
                'mobile' => $record->mobile,
                'alternate_mobile' => $record->alternate_mobile,
                'country' => $record->country,
                'state' => $record->state,
                'city' => $record->city,
                'job_title' => $record->job_title,
                'address' => $record->address,
                'lead_source_id' => $record->lead_source_id,
                'lead_campaign' => $record->lead_campaign,
                'business_unit_id' => $record->business_unit_id,
                'owner_id' => $record->owner_id,
                'lead_stage_id' => $record->lead_stage_id,
                'priority' => $record->priority,
                'industry_id' => $record->industry_id,
                'interested_brand' => $record->interested_brand,
                'expected_investment' => $record->expected_investment,
                'description' => $record->description,
                'first_venture' => $record->first_venture,
                'next_follow_up_date' => optional($record->next_follow_up_date)->toDateString(),
            ];
            $this->custom = app(CustomFieldService::class)->valuesFor($record);
        } else {
            abort_unless($actor->can('leads.create'), 403);
            $this->lead = [
                'first_name' => '', 'last_name' => '', 'company_name' => '', 'email' => '', 'mobile' => '',
                'alternate_mobile' => '', 'country' => 'India', 'state' => '', 'city' => '', 'job_title' => '', 'address' => '',
                'lead_source_id' => '', 'lead_campaign' => '',
                'business_unit_id' => $actor->business_unit_id ?: BusinessUnit::query()->value('id'),
                'owner_id' => $actor->id,
                'lead_stage_id' => LeadStage::query()->where('slug', 'new')->value('id'),
                'priority' => 'medium', 'industry_id' => '', 'interested_brand' => '',
                'expected_investment' => '', 'description' => '', 'first_venture' => '', 'next_follow_up_date' => '',
            ];
        }
    }

    public function save(LeadService $leads, CustomFieldService $fields)
    {
        $this->validate([
            'lead.first_name' => 'required|string|max:100',
            'lead.email' => 'nullable|email|max:255',
            'lead.mobile' => 'nullable|string|max:30',
            'lead.lead_stage_id' => 'required',
            'lead.business_unit_id' => 'required',
            'lead.priority' => 'required|in:low,medium,high,urgent',
            'lead.expected_investment' => 'nullable|numeric|min:0',
            'lead.job_title' => 'nullable|string|max:150',
            'lead.first_venture' => 'nullable|string|max:5000',
        ]);

        $record = $this->leadId ? Lead::query()->findOrFail($this->leadId) : null;
        $saved = $leads->persist(auth()->user(), $this->lead, $record, $this->confirmDuplicate);
        $fields->sync($saved, 'lead', $this->custom);
        session()->flash('status', 'Lead saved.');

        return redirect()->route('leads.show', $saved);
    }

    public function deleteEntry(LeadService $leads)
    {
        $lead = Lead::query()->findOrFail($this->leadId);
        $this->ensureSuperAdmin();
        try {
            $leads->delete(auth()->user(), $lead);
        } catch (ValidationException $exception) {
            $this->deletionBlocked($exception);

            return null;
        }
        session()->flash('status', 'Lead deleted.');

        return redirect()->route('leads.index');
    }

    public function render()
    {
        $unitId = $this->lead['business_unit_id'] ?? null;

        return view('livewire.leads.form', [
            'stages' => LeadStage::query()->where('is_active', true)->where('is_converted', false)->orderBy('sort_order')->get(),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => auth()->user()->canAccessAllUnits() ? BusinessUnit::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'owners' => User::query()->where('is_active', true)->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))->orderBy('name')->get(),
            'definitions' => app(CustomFieldService::class)->definitions('lead'),
            'lockedOwner' => auth()->user()->seesOnlyOwnedRecords(),
        ])->layout('components.layouts.app');
    }
}
