<?php

namespace App\Livewire\Leads;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\BusinessUnit;
use App\Models\Document;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\CustomFieldService;
use App\Services\LeadService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use DeletesAsSuperAdmin;
    use WithFileUploads;

    public ?int $leadId = null;

    public array $lead = [];

    public array $custom = [];

    public bool $confirmDuplicate = false;

    public bool $canEdit = true;

    public string $tab = 'overview';

    public array $activity = [];

    public $upload;

    public function mount($record = null): void
    {
        $actor = auth()->user();
        $record = $record ? Lead::query()->findOrFail($record instanceof Lead ? $record->id : $record) : null;
        $this->leadId = $record?->id;
        $this->activity = $this->blankActivity();

        if ($record) {
            abort_unless($actor->can('view', $record), 403);
            $this->canEdit = $actor->can('update', $record);
            $requested = (string) request('tab', '');
            $current = LeadStage::tabForSlug($record->stage?->slug);
            $this->tab = $requested === 'activity' || in_array($requested, LeadStage::pipelineSlugs(), true)
                ? $requested
                : $current;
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
            $this->canEdit = true;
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

    public function setTab(string $tab, LeadService $leads): void
    {
        if ($tab !== 'activity' && ! in_array($tab, LeadStage::pipelineSlugs(), true)) {
            return;
        }

        $this->tab = $tab;

        if ($tab === 'activity' || ! $this->leadId) {
            return;
        }

        if (! $this->canEdit) {
            return;
        }

        $stage = LeadStage::query()->where('slug', $tab)->where('is_active', true)->first()
            ?? ($tab === 'converted' ? LeadStage::query()->where(fn ($query) => $query->where('slug', 'converted')->orWhere('is_converted', true))->first() : null);
        if (! $stage) {
            return;
        }

        $lead = Lead::query()->findOrFail($this->leadId);
        if ($lead->converted_at && $stage->slug !== 'converted' && ! $stage->is_converted) {
            return;
        }

        $this->lead['lead_stage_id'] = $stage->id;
        $this->tab = $tab;
        if ((int) $lead->lead_stage_id !== (int) $stage->id) {
            $leads->persist(auth()->user(), $this->lead, $lead, true);
        }
    }

    public function save(LeadService $leads, CustomFieldService $fields)
    {
        abort_unless($this->canEdit, 403);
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
        $saved->load('stage');
        if ($saved->stage && ($saved->stage->slug === 'converted' || $saved->stage->is_converted) && ! $saved->converted_at && auth()->user()->can('opportunities.create')) {
            return redirect()->route('leads.convert', $saved);
        }
        session()->flash('status', 'Lead saved.');

        return redirect()->route('leads.edit', $saved);
    }

    public function saveActivity(ActivityService $activities): void
    {
        $lead = Lead::query()->findOrFail($this->leadId);
        $this->validate([
            'activity.subject' => 'required|string|max:255',
            'activity.activity_type_id' => 'required|exists:activity_types,id',
            'activity.activity_date' => 'required|date',
            'activity.next_follow_up_date' => 'nullable|date',
        ]);
        $activities->log(auth()->user(), $lead, $this->activity);
        $this->activity = $this->blankActivity();
        session()->flash('status', 'Activity saved.');
    }

    public function complete(int $activityId, ActivityService $activities): void
    {
        $activities->complete(auth()->user(), Activity::query()->findOrFail($activityId));
    }

    public function saveDocument(): void
    {
        $lead = Lead::query()->findOrFail($this->leadId);
        $this->authorize('create', Document::class);
        $this->validate(['upload' => 'required|file|max:10240']);
        $path = $this->upload->store('documents', 'local');
        $lead->documents()->create([
            'business_unit_id' => $lead->business_unit_id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->upload->getClientOriginalName(),
            'mime' => $this->upload->getMimeType(),
            'size' => $this->upload->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
        $this->upload = null;
    }

    public function archive(LeadService $leads)
    {
        $lead = Lead::query()->findOrFail($this->leadId);
        $leads->archive(auth()->user(), $lead);
        session()->flash('status', 'Lead archived.');

        return redirect()->route('leads.index');
    }

    public function disqualify(LeadService $leads)
    {
        $lead = Lead::query()->findOrFail($this->leadId);
        $leads->disqualify(auth()->user(), $lead);
        session()->flash('status', 'Lead disqualified.');

        return redirect()->route('leads.edit', $lead);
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
        $record = $this->leadId ? Lead::query()->with([
            'stage', 'source', 'owner', 'industry', 'businessUnit', 'duplicateOf',
            'account', 'contact', 'opportunity',
            'activities.type', 'activities.assignee', 'activities.creator', 'documents',
            'statusHistories.user', 'ownershipHistories.toUser',
        ])->find($this->leadId) : null;

        return view('livewire.leads.form', [
            'record' => $record,
            'pipeline' => LeadStage::pipeline(),
            'currentStageTab' => LeadStage::tabForSlug($record?->stage?->slug),
            'stages' => LeadStage::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'lockedStage' => (bool) $record?->converted_at,
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => auth()->user()->canAccessAllUnits() ? BusinessUnit::query()->where('is_active', true)->orderBy('name')->get() : collect(),
            'owners' => User::query()->where('is_active', true)->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))->orderBy('name')->get(),
            'definitions' => app(CustomFieldService::class)->definitions('lead'),
            'lockedOwner' => ! auth()->user()->can('leads.assign') || ! $this->canEdit,
            'types' => ActivityType::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => $record
                ? User::query()->where('business_unit_id', $record->business_unit_id)->where('is_active', true)->orderBy('name')->get()
                : collect(),
        ])->layout('components.layouts.app');
    }

    public function updatedLeadLeadStageId(mixed $value, LeadService $leads): void
    {
        if (! $this->leadId || ! $this->canEdit) {
            return;
        }

        $stage = LeadStage::query()->whereKey($value)->first();
        if (! $stage) {
            return;
        }

        $lead = Lead::query()->findOrFail($this->leadId);
        if ($lead->converted_at) {
            $this->lead['lead_stage_id'] = $lead->lead_stage_id;
            $this->tab = 'converted';

            return;
        }

        $this->lead['lead_stage_id'] = $stage->id;
        $leads->persist(auth()->user(), $this->lead, $lead, true);
        $this->tab = LeadStage::tabForSlug($stage->slug);

        if (($stage->slug === 'converted' || $stage->is_converted) && auth()->user()->can('opportunities.create')) {
            $this->redirectRoute('leads.convert', $this->leadId);
        }
    }

    private function blankActivity(): array
    {
        return [
            'subject' => '',
            'description' => '',
            'activity_type_id' => ActivityType::query()->where('slug', 'task')->value('id'),
            'activity_date' => now()->toDateString(),
            'start_time' => '',
            'end_time' => '',
            'assigned_to' => auth()->id(),
            'outcome' => '',
            'next_follow_up_date' => '',
            'completed' => false,
        ];
    }
}
