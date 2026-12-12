<?php

use App\Models\Lead;
use App\Models\LeadStage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $leadStages = [
            'new' => 'New Lead',
            'attempting-contact' => 'Attempting Contact',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'nurturing' => 'Nurturing / Follow-up',
            'converted' => 'Converted',
        ];

        $order = 1;
        foreach ($leadStages as $slug => $name) {
            LeadStage::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => $order++,
                'is_active' => true,
                'is_converted' => $slug === 'converted',
                'is_system' => $slug === 'converted',
            ]);
        }

        $remap = [
            'attempting-contact' => ['not-contacted', 'attempted-to-contact'],
            'contacted' => ['connected', 'interested'],
            'nurturing' => ['follow-up-required', 'not-interested', 'disqualified'],
        ];
        foreach ($remap as $targetSlug => $fromSlugs) {
            $targetId = LeadStage::query()->where('slug', $targetSlug)->value('id');
            $fromIds = LeadStage::query()->whereIn('slug', $fromSlugs)->pluck('id');
            if ($targetId && $fromIds->isNotEmpty()) {
                Lead::withoutGlobalScopes()->whereIn('lead_stage_id', $fromIds)->update(['lead_stage_id' => $targetId]);
            }
        }

        LeadStage::query()->whereNotIn('slug', array_keys($leadStages))->update(['is_active' => false]);
    }

    public function down(): void
    {
        LeadStage::query()->update(['is_active' => true]);
    }
};
