<?php

namespace App\Livewire\Opportunities;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Document;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\ActivityService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use WithFileUploads;

    public Opportunity $opportunity;

    public array $activity = [];

    public $upload;

    public function mount(Opportunity $opportunity): void
    {
        $this->opportunity = Opportunity::query()->findOrFail($opportunity->id);
        $this->authorize('view', $this->opportunity);
        $this->activity = [
            'subject' => '', 'description' => '', 'activity_type_id' => ActivityType::query()->where('slug', 'internal-note')->value('id'),
            'activity_date' => now()->toDateString(), 'start_time' => '', 'end_time' => '', 'assigned_to' => auth()->id(),
            'outcome' => '', 'next_follow_up_date' => '', 'completed' => false,
        ];
    }

    public function saveActivity(ActivityService $activities): void
    {
        $this->validate(['activity.subject' => 'required|string|max:255', 'activity.activity_type_id' => 'required']);
        $activities->log(auth()->user(), $this->opportunity, $this->activity);
        $this->activity['subject'] = '';
        $this->activity['description'] = '';
        $this->opportunity->refresh();
    }

    public function complete(int $activityId, ActivityService $activities): void
    {
        $activities->complete(auth()->user(), Activity::query()->findOrFail($activityId));
    }

    public function saveDocument(): void
    {
        $this->authorize('create', Document::class);
        $this->validate(['upload' => 'required|file|max:10240']);
        $path = $this->upload->store('documents', 'local');
        $this->opportunity->documents()->create([
            'business_unit_id' => $this->opportunity->business_unit_id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->upload->getClientOriginalName(),
            'mime' => $this->upload->getMimeType(),
            'size' => $this->upload->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
        $this->upload = null;
    }

    public function render()
    {
        $this->opportunity->load(['account', 'contact', 'lead', 'owner', 'salesManager', 'stage', 'businessUnit', 'activities.type', 'documents', 'statusHistories.user']);

        return view('livewire.opportunities.show', [
            'types' => ActivityType::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'users' => User::query()->where('business_unit_id', $this->opportunity->business_unit_id)->where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
