<?php

namespace Database\Seeders;

use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\OpportunityStage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $leadStages = [
            'New', 'Not Contacted', 'Contacted', 'Attempted to Contact', 'Connected',
            'Interested', 'Qualified', 'Follow-up Required', 'Nurturing', 'Not Interested',
            'Disqualified', 'Converted',
        ];

        foreach ($leadStages as $index => $name) {
            $slug = Str::slug($name);
            LeadStage::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
                'is_converted' => $slug === 'converted',
                'is_system' => $slug === 'converted',
            ]);
        }

        $opportunityStages = [
            ['Qualification', false, false, false, false],
            ['Needs Analysis', false, false, false, false],
            ['Initial Discussion', false, false, false, false],
            ['Proposal Shared', false, false, false, false],
            ['Negotiation', false, false, false, false],
            ['Due Diligence', false, false, false, false],
            ['Documentation', false, false, false, false],
            ['Commercial Closure', false, false, false, true],
            ['Won', true, true, false, true],
            ['Lost', true, false, true, false],
            ['On Hold', true, false, false, false],
        ];

        foreach ($opportunityStages as $index => [$name, $closed, $won, $lost, $finance]) {
            OpportunityStage::query()->updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
                'is_closed' => $closed,
                'is_won' => $won,
                'is_lost' => $lost,
                'is_finance_visible' => $finance,
                'is_system' => in_array(Str::slug($name), ['won', 'lost'], true),
            ]);
        }

        foreach (['Website', 'Referral', 'Cold Call', 'Walk-in', 'Event', 'FB', 'IG', 'Google Ads', 'Other'] as $index => $name) {
            LeadSource::query()->updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $this->replaceMetaAdsSource();

        foreach (['Real Estate', 'Franchise', 'Hospitality', 'Retail', 'Education', 'Healthcare', 'Other'] as $name) {
            Industry::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }

        foreach (['Customer', 'Investor', 'Company', 'Business Entity'] as $name) {
            AccountType::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }

        $activities = [
            ['Phone Call', 'call'],
            ['Incoming Call', 'call'],
            ['Outgoing Call', 'call'],
            ['WhatsApp Interaction', 'whatsapp'],
            ['Email', 'email'],
            ['Meeting', 'meeting'],
            ['Site Visit', 'meeting'],
            ['Follow-up', 'follow_up'],
            ['Internal Note', 'note'],
            ['Task', 'task'],
        ];

        foreach ($activities as $index => [$name, $group]) {
            ActivityType::query()->updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'group' => $group,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function replaceMetaAdsSource(): void
    {
        $meta = LeadSource::query()->where('slug', 'meta-ads')->first();
        if (! $meta) {
            return;
        }

        $fbId = LeadSource::query()->where('slug', 'fb')->value('id');
        $igId = LeadSource::query()->where('slug', 'ig')->value('id');

        if ($igId) {
            Lead::withoutGlobalScopes()
                ->where('lead_source_id', $meta->id)
                ->where('external_platform', 'instagram')
                ->update(['lead_source_id' => $igId]);
        }

        if ($fbId) {
            Lead::withoutGlobalScopes()
                ->where('lead_source_id', $meta->id)
                ->update(['lead_source_id' => $fbId]);
        }

        $meta->delete();
    }
}
