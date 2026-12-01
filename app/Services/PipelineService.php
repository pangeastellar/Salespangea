<?php

namespace App\Services;

use App\Models\Opportunity;

class PipelineService
{
    /**
     * @return array{count: int, value: float, weighted: float, stages: array<int, array{name: string, count: int, value: float, weighted: float}>}
     */
    public function summary(?int $businessUnitId = null): array
    {
        $rows = Opportunity::query()
            ->with('stage')
            ->whereHas('stage', fn ($query) => $query->where('is_closed', false))
            ->when($businessUnitId, fn ($query) => $query->where('business_unit_id', $businessUnitId))
            ->get();

        $weighted = round($rows->sum(fn (Opportunity $opportunity) => (float) $opportunity->deal_value * ($opportunity->probability / 100)), 2);

        $stages = [];
        foreach ($rows->groupBy('opportunity_stage_id') as $group) {
            $stage = $group->first()->stage;
            $stages[] = [
                'name' => $stage?->name ?? 'Unknown',
                'count' => $group->count(),
                'value' => round((float) $group->sum('deal_value'), 2),
                'weighted' => round($group->sum(fn (Opportunity $opportunity) => (float) $opportunity->deal_value * ($opportunity->probability / 100)), 2),
            ];
        }

        return [
            'count' => $rows->count(),
            'value' => round((float) $rows->sum('deal_value'), 2),
            'weighted' => $weighted,
            'stages' => $stages,
        ];
    }
}
