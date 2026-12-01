<?php

namespace App\Livewire\Leads;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Document;
use App\Models\Lead;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\CustomFieldService;
use App\Services\LeadService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use WithFileUploads;

    public Lead $lead;

    public string $tab = 'overview';

    public array $activity = [];

    public $upload;

    public function mount(Lead $lead): void
    {
        $this->lead = Lead::query()->findOrFail($lead->id);
        $this->authorize('view', $this->lead);
        $this->tab = request('tab', 'overview');
        $this->activity = $this->blankActivity();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $group = match ($tab) {
            'notes' => 'note',
            'tasks' => 'task',
            'calls' => 'call',
            'meetings' => 'meeting',
            'emails' => 'email',
            default => null,
        };
        if ($group) {
            $this->activity['activity_type_id'] = ActivityType::query()->where('group', $group)->value('id');
        }
    }

    public function saveActivity(ActivityService $activities): void
    {
        $this->validate([
            'activity.subject' => 'required|string|max:255',
            'activity.activity_type_id' => 'required|exists:activity_types,id',
            'activity.activity_date' => 'required|date',
            'activity.next_follow_up_date' => 'nullable|date',
        ]);
        $activities->log(auth()->user(), $this->lead, $this->activity);
        $this->lead->refresh();
        $this->activity = $this->blankActivity();
        session()->flash('status', 'Activity saved.');
    }

    public function complete(int $activityId, ActivityService $activities): void
    {
        $activities->complete(auth()->user(), Activity::query()->findOrFail($activityId));
        $this->lead->refresh();
    }

    public function saveDocument(): void
    {
        $this->authorize('create', Document::class);
        $this->validate(['upload' => 'required|file|max:10240']);
        $path = $this->upload->store('documents', 'local');
        $this->lead->documents()->create([
            'business_unit_id' => $this->lead->business_unit_id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->upload->getClientOriginalName(),
            'mime' => $this->upload->getMimeType(),
            'size' => $this->upload->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
        $this->upload = null;
        $this->lead->refresh();
    }

    public function archive(LeadService $leads)
    {
        $leads->archive(auth()->user(), $this->lead);
        session()->flash('status', 'Lead archived.');

        return redirect()->route('leads.index');
    }

    public function deleteLead(LeadService $leads)
    {
        $leads->delete(auth()->user(), $this->lead);
        session()->flash('status', 'Lead deleted.');

        return redirect()->route('leads.index');
    }

    public function render(CustomFieldService $fields)
    {
        $this->lead->load([
            'stage', 'source', 'owner', 'industry', 'businessUnit', 'creator', 'account', 'contact', 'opportunity',
            'activities.type', 'activities.assignee', 'documents', 'statusHistories.user', 'ownershipHistories.toUser', 'audits.user',
        ]);

        $activities = $this->lead->activities;
        $groups = [
            'calls' => ['call'],
            'meetings' => ['meeting'],
            'emails' => ['email'],
            'notes' => ['note'],
            'tasks' => ['task', 'follow_up'],
        ];

        return view('livewire.leads.show', [
            'definitions' => $fields->definitions('lead'),
            'customValues' => $fields->valuesFor($this->lead),
            'types' => ActivityType::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => User::query()->where('business_unit_id', $this->lead->business_unit_id)->where('is_active', true)->orderBy('name')->get(),
            'visibleActivities' => isset($groups[$this->tab])
                ? $activities->filter(fn ($activity) => in_array($activity->type?->group, $groups[$this->tab], true))
                : $activities,
        ])->layout('components.layouts.app');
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
