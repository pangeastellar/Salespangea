<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\Lead;
use App\Services\PipelineService;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(PipelineService $pipeline)
    {
        $user = auth()->user();
        abort_unless($user->can('pipeline.view') || $user->can('leads.view') || $user->can('accounts.view'), 403);

        $openLeads = $user->can('leads.view')
            ? Lead::query()
                ->whereNull('archived_at')
                ->whereNull('converted_at')
                ->whereDoesntHave('stage', fn ($query) => $query->where('slug', 'disqualified'))
                ->count()
            : 0;

        $overdue = $user->can('activities.view')
            ? Activity::query()->whereNull('completed_at')->whereDate('next_follow_up_date', '<', today())->count()
            : 0;

        $dueToday = $user->can('activities.view')
            ? Activity::query()->whereNull('completed_at')->whereDate('next_follow_up_date', today())->count()
            : 0;

        return view('livewire.dashboard', [
            'openLeads' => $openLeads,
            'overdue' => $overdue,
            'dueToday' => $dueToday,
            'pipeline' => $user->can('pipeline.view') || $user->can('opportunities.view') ? $pipeline->summary() : null,
            'followUps' => $user->can('activities.view')
                ? Activity::query()->with('type')->whereNull('completed_at')->whereNotNull('next_follow_up_date')->orderBy('next_follow_up_date')->limit(8)->get()
                : collect(),
        ])->layout('components.layouts.app');
    }
}
