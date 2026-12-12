<?php

namespace App\Livewire\Opportunities;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Account;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\CustomFieldService;
use App\Services\OpportunityService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use DeletesAsSuperAdmin;
    use WithFileUploads;

    public ?int $opportunityId = null;

    public array $opportunity = [];

    public array $custom = [];

    public bool $canEdit = true;

    public array $activity = [];

    public $upload;

    public function mount($record = null): void
    {
        $record = $record ? Opportunity::query()->findOrFail($record instanceof Opportunity ? $record->id : $record) : null;
        $this->opportunityId = $record?->id;
        $actor = auth()->user();

        $this->activity = [
            'subject' => '', 'description' => '', 'activity_type_id' => ActivityType::query()->where('slug', 'internal-note')->value('id'),
            'activity_date' => now()->toDateString(), 'next_follow_up_date' => '',
        ];

        if ($record) {
            abort_unless($actor->can('view', $record), 403);
            $this->canEdit = $actor->can('update', $record);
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
            $this->canEdit = true;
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
        abort_unless($this->canEdit, 403);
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

        return redirect()->route('opportunities.edit', $saved);
    }

    public function saveActivity(ActivityService $activities): void
    {
        $opportunity = Opportunity::query()->findOrFail($this->opportunityId);
        $this->validate(['activity.subject' => 'required|string|max:255', 'activity.activity_type_id' => 'required']);
        $activities->log(auth()->user(), $opportunity, $this->activity);
        $this->activity['subject'] = '';
        $this->activity['description'] = '';
        session()->flash('status', 'Activity saved.');
    }

    public function complete(int $activityId, ActivityService $activities): void
    {
        $activities->complete(auth()->user(), Activity::query()->findOrFail($activityId));
    }

    public function saveDocument(): void
    {
        $opportunity = Opportunity::query()->findOrFail($this->opportunityId);
        $this->authorize('create', Document::class);
        $this->validate(['upload' => 'required|file|max:10240']);
        $path = $this->upload->store('documents', 'local');
        $opportunity->documents()->create([
            'business_unit_id' => $opportunity->business_unit_id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->upload->getClientOriginalName(),
            'mime' => $this->upload->getMimeType(),
            'size' => $this->upload->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
        $this->upload = null;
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

        $record = $this->opportunityId
            ? Opportunity::query()->with(['lead', 'activities.type', 'documents', 'statusHistories'])->find($this->opportunityId)
            : null;

        return view('livewire.opportunities.form', [
            'record' => $record,
            'accounts' => Account::query()->orderBy('name')->get(),
            'contacts' => $accountId ? Contact::query()->where('account_id', $accountId)->orderBy('first_name')->get() : collect(),
            'stages' => OpportunityStage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => User::query()->where('is_active', true)
                ->when(! auth()->user()->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', auth()->user()->business_unit_id))
                ->orderBy('name')->get(),
            'definitions' => app(CustomFieldService::class)->definitions('opportunity'),
            'lockedOwner' => ! auth()->user()->can('opportunities.assign') || ! $this->canEdit,
            'types' => ActivityType::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ])->layout('components.layouts.app');
    }
}
