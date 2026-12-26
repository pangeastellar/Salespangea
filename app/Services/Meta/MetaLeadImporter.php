<?php

namespace App\Services\Meta;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\MetaCampaign;
use App\Models\MetaConnection;
use App\Models\MetaLeadReview;
use App\Models\MetaSyncLog;
use App\Models\User;
use App\Notifications\RepeatMetaEnquiry;
use App\Services\DuplicateLeadDetector;
use App\Services\LeadRoundRobinService;
use App\Support\Normalizer;
use RuntimeException;

class MetaLeadImporter
{
    public function __construct(
        private DuplicateLeadDetector $duplicates,
        private LeadRoundRobinService $roundRobin,
    ) {}

    /**
     * @return array{campaigns_seen: int, leads_created: int, repeats_attached: int, reviews_opened: int}
     */
    public function sync(MetaConnection $connection): array
    {
        $connection->loadMissing('businessUnit');
        if (! $connection->default_owner_id) {
            throw new RuntimeException('Choose a default owner before syncing.');
        }

        $counts = ['campaigns_seen' => 0, 'leads_created' => 0, 'repeats_attached' => 0, 'reviews_opened' => 0];

        try {
            $graph = new MetaGraphClient($connection);
            $campaigns = $this->syncCampaigns($connection, $graph);
            $counts['campaigns_seen'] = count($campaigns);

            foreach ($campaigns as $campaign) {
                if (! $campaign->isFetchable()) {
                    continue;
                }
                foreach ($this->ads($graph, $campaign) as $ad) {
                    foreach ($this->leads($graph, $ad) as $lead) {
                        $this->tally($counts, $this->importGraphLead($connection, $lead, $campaign));
                    }
                }
            }

            $connection->update(['last_synced_at' => now(), 'last_error' => null]);
            $this->log($connection, 'ok', $counts, null);
        } catch (RuntimeException $exception) {
            $connection->update(['last_error' => $exception->getMessage()]);
            $this->log($connection, 'failed', $counts, $exception->getMessage());
            throw $exception;
        }

        return $counts;
    }

    public function importWebhookLead(MetaConnection $connection, string $leadgenId): string
    {
        $graph = new MetaGraphClient($connection);
        $lead = $graph->get($leadgenId, [
            'fields' => 'id,created_time,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,field_data,platform',
        ], true);
        $campaign = $this->ensureCampaign($connection, $graph, (string) ($lead['campaign_id'] ?? ''), (string) ($lead['campaign_name'] ?? ''));

        return $this->importGraphLead($connection, $lead, $campaign);
    }

    public function nameFlag(BusinessUnit $unit, string $name): ?string
    {
        $haystack = strtolower($name);
        $hasPangea = str_contains($haystack, 'pangea');
        $hasPfl = str_contains($haystack, 'pfl');
        $code = strtoupper($unit->code);

        if ($hasPfl && $hasPangea) {
            return 'both';
        }
        if (! $hasPfl && ! $hasPangea) {
            return 'unclear';
        }
        if ($code === 'PFL' && $hasPfl && ! $hasPangea) {
            return null;
        }
        if ($code === 'PANGEA' && $hasPangea && ! $hasPfl) {
            return null;
        }

        return 'conflict';
    }

    /**
     * @return list<MetaCampaign>
     */
    private function syncCampaigns(MetaConnection $connection, MetaGraphClient $graph): array
    {
        $rows = $graph->collect($connection->adAccountPath().'/campaigns', [
            'fields' => 'id,name,effective_status',
        ]);
        $seen = [];
        $campaigns = [];

        foreach ($rows as $row) {
            $externalId = (string) ($row['id'] ?? '');
            if ($externalId === '') {
                continue;
            }
            $seen[] = $externalId;
            $name = (string) ($row['name'] ?? 'Untitled campaign');
            $campaigns[] = MetaCampaign::query()->updateOrCreate(
                ['business_unit_id' => $connection->business_unit_id, 'external_id' => $externalId],
                [
                    'meta_connection_id' => $connection->id,
                    'name' => $name,
                    'effective_status' => (string) ($row['effective_status'] ?? ''),
                    'name_flag' => $connection->businessUnit ? $this->nameFlag($connection->businessUnit, $name) : 'unclear',
                    'last_synced_at' => now(),
                ],
            );
        }

        if ($seen !== []) {
            MetaCampaign::query()
                ->where('meta_connection_id', $connection->id)
                ->whereNotIn('external_id', $seen)
                ->update(['effective_status' => 'DELETED']);
        }

        return $campaigns;
    }

    private function ensureCampaign(MetaConnection $connection, MetaGraphClient $graph, string $externalId, string $fallbackName): ?MetaCampaign
    {
        if ($externalId === '') {
            return null;
        }

        $existing = MetaCampaign::query()
            ->where('business_unit_id', $connection->business_unit_id)
            ->where('external_id', $externalId)
            ->first();
        if ($existing) {
            return $existing;
        }

        $name = $fallbackName;
        $status = 'ACTIVE';
        try {
            $remote = $graph->get($externalId, ['fields' => 'id,name,effective_status']);
            $name = (string) ($remote['name'] ?? $name);
            $status = (string) ($remote['effective_status'] ?? $status);
        } catch (RuntimeException) {
            $name = $name !== '' ? $name : 'Meta campaign '.$externalId;
        }

        $connection->loadMissing('businessUnit');

        return MetaCampaign::query()->create([
            'meta_connection_id' => $connection->id,
            'business_unit_id' => $connection->business_unit_id,
            'external_id' => $externalId,
            'name' => $name !== '' ? $name : 'Meta campaign '.$externalId,
            'effective_status' => $status,
            'name_flag' => $connection->businessUnit ? $this->nameFlag($connection->businessUnit, $name) : 'unclear',
            'last_synced_at' => now(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ads(MetaGraphClient $graph, MetaCampaign $campaign): array
    {
        try {
            return $graph->collect($campaign->external_id.'/ads', [
                'fields' => 'id,name,adset{id,name}',
            ]);
        } catch (RuntimeException $exception) {
            $this->guardMetaError($exception);

            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $ad
     * @return list<array<string, mixed>>
     */
    private function leads(MetaGraphClient $graph, array $ad): array
    {
        $adId = (string) ($ad['id'] ?? '');
        if ($adId === '') {
            return [];
        }

        try {
            $rows = $graph->collect($adId.'/leads', [
                'fields' => 'id,created_time,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,field_data,platform',
            ], true);
        } catch (RuntimeException $exception) {
            $this->guardMetaError($exception);

            return [];
        }

        return array_map(function (array $row) use ($ad) {
            $row['ad_name'] = $row['ad_name'] ?? ($ad['name'] ?? null);
            $row['adset_name'] = $row['adset_name'] ?? ($ad['adset']['name'] ?? null);
            $row['adset_id'] = $row['adset_id'] ?? ($ad['adset']['id'] ?? null);

            return $row;
        }, $rows);
    }

    /**
     * @param  array<string, mixed>  $remote
     */
    private function importGraphLead(MetaConnection $connection, array $remote, ?MetaCampaign $campaign): string
    {
        $connection->loadMissing('businessUnit');
        $externalId = (string) ($remote['id'] ?? '');
        if ($externalId === '') {
            return 'skipped';
        }

        $exists = Lead::withoutGlobalScopes()
            ->where('external_id', $externalId)
            ->whereIn('external_platform', ['facebook', 'instagram'])
            ->exists();
        if ($exists) {
            return 'skipped';
        }

        $answers = $this->answers($remote['field_data'] ?? []);
        $email = Normalizer::email($this->pick($answers, ['email']));
        $mobile = Normalizer::phone($this->pick($answers, ['phone_number', 'phone', 'mobile']));
        $emailLead = $this->duplicates->findByEmail((int) $connection->business_unit_id, $email);
        $mobileLead = $this->duplicates->findByMobile((int) $connection->business_unit_id, $mobile);

        $adSetName = (string) ($remote['adset_name'] ?? '');
        if ($adSetName === '' && ! empty($remote['adset_id'])) {
            try {
                $adSet = (new MetaGraphClient($connection))->get((string) $remote['adset_id'], ['fields' => 'name']);
                $adSetName = (string) ($adSet['name'] ?? '');
            } catch (RuntimeException) {
                $adSetName = '';
            }
        }

        $campaignName = $campaign?->name ?: (string) ($remote['campaign_name'] ?? '');
        $platform = $this->platform($adSetName, isset($remote['platform']) ? (string) $remote['platform'] : null);
        $summary = $this->summary($answers, $campaignName, $adSetName, (string) ($remote['ad_name'] ?? ''));

        if ($emailLead && $mobileLead && $emailLead->id !== $mobileLead->id) {
            MetaLeadReview::query()->create([
                'meta_connection_id' => $connection->id,
                'business_unit_id' => $connection->business_unit_id,
                'email_lead_id' => $emailLead->id,
                'mobile_lead_id' => $mobileLead->id,
                'reason' => 'split_match',
                'campaign_name' => $campaignName !== '' ? $campaignName : null,
                'ad_set_name' => $adSetName !== '' ? $adSetName : null,
                'answers' => $answers['raw'],
            ]);

            return 'review';
        }

        $existing = $emailLead ?? $mobileLead;
        if ($existing) {
            $this->attachRepeat($connection, $existing, $summary);

            return 'repeat';
        }

        $lead = $this->createLead($connection, $remote, $campaign, $answers, $email, $mobile, $adSetName, $campaignName, $platform);

        if ($lead->meta_name_flag) {
            MetaLeadReview::query()->create([
                'meta_connection_id' => $connection->id,
                'business_unit_id' => $connection->business_unit_id,
                'lead_id' => $lead->id,
                'reason' => 'campaign_name',
                'campaign_name' => $campaignName !== '' ? $campaignName : null,
                'ad_set_name' => $adSetName !== '' ? $adSetName : null,
                'answers' => $answers['raw'],
            ]);

            return 'review_created';
        }

        return 'created';
    }

    /**
     * @param  array<string, mixed>  $remote
     * @param  array{fields: array<string, string>, raw: list<array{name: string, value: string}>}  $answers
     */
    private function createLead(
        MetaConnection $connection,
        array $remote,
        ?MetaCampaign $campaign,
        array $answers,
        ?string $email,
        ?string $mobile,
        string $adSetName,
        string $campaignName,
        string $platform,
    ): Lead {
        $fullName = $this->pick($answers, ['full_name', 'fullname', 'name']) ?? '';
        $first = $this->pick($answers, ['first_name', 'firstname']);
        $last = $this->pick($answers, ['last_name', 'lastname']);
        if ($first === null && $fullName !== '') {
            $parts = preg_split('/\s+/', $fullName, 2) ?: [];
            $first = $parts[0] ?? null;
            $last = $last ?? ($parts[1] ?? null);
        }

        $stageId = LeadStage::query()->where('slug', 'new')->value('id');
        if (! $stageId) {
            throw new RuntimeException('The New lead stage is missing.');
        }

        $budgetRaw = $this->pick($answers, ['budget', 'expected_investment', 'investment']);
        $budget = $this->money($budgetRaw);
        $extras = $this->unmapped($answers, $budget === null ? $budgetRaw : null);
        $flag = $campaign?->name_flag;
        if ($flag === null && $campaignName !== '' && $connection->businessUnit) {
            $flag = $this->nameFlag($connection->businessUnit, $campaignName);
        }

        $ownerId = $this->roundRobin->nextOwnerId(
            (int) $connection->business_unit_id,
            $connection->default_owner_id ? (int) $connection->default_owner_id : null,
        );

        return Lead::query()->create([
            'business_unit_id' => $connection->business_unit_id,
            'owner_id' => $ownerId,
            'created_by' => $ownerId,
            'updated_by' => $ownerId,
            'first_name' => $first !== null && $first !== '' ? $first : 'Meta lead',
            'last_name' => $last,
            'email' => $email,
            'mobile' => $mobile,
            'city' => $this->pick($answers, ['city']),
            'job_title' => $this->pick($answers, ['job_title', 'jobtitle']),
            'first_venture' => $this->pick($answers, ['first_venture', 'first venture']),
            'expected_investment' => $budget,
            'description' => $extras !== '' ? $extras : null,
            'lead_stage_id' => $stageId,
            'lead_source_id' => LeadSource::query()->where('slug', $platform === 'instagram' ? 'ig' : 'fb')->value('id'),
            'lead_campaign' => $campaignName !== '' ? $campaignName : null,
            'priority' => 'medium',
            'external_platform' => $platform,
            'external_id' => (string) $remote['id'],
            'campaign_name' => $campaignName !== '' ? $campaignName : null,
            'campaign_external_id' => $campaign?->external_id ?: (($remote['campaign_id'] ?? null) ?: null),
            'ad_set_name' => $adSetName !== '' ? $adSetName : null,
            'ad_set_external_id' => ($remote['adset_id'] ?? null) ?: null,
            'ad_name' => ($remote['ad_name'] ?? null) ?: null,
            'ad_external_id' => ($remote['ad_id'] ?? null) ?: null,
            'meta_name_flag' => $flag,
        ]);
    }

    private function attachRepeat(MetaConnection $connection, Lead $lead, string $summary): void
    {
        $typeId = ActivityType::query()->where('slug', 'internal-note')->value('id');
        $ownerId = $lead->owner_id ?: $connection->default_owner_id;

        Activity::query()->create([
            'business_unit_id' => $lead->business_unit_id,
            'lead_id' => $lead->id,
            'activity_type_id' => $typeId,
            'subject' => 'Meta enquiry repeated',
            'description' => $summary,
            'activity_date' => now()->toDateString(),
            'assigned_to' => $ownerId,
            'created_by' => $ownerId,
            'completed_at' => now(),
        ]);

        $lead->update(['last_activity_at' => now()]);

        if ($ownerId) {
            User::query()->find($ownerId)?->notify(new RepeatMetaEnquiry($lead));
        }
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function tally(array &$counts, string $result): void
    {
        if ($result === 'created') {
            $counts['leads_created']++;
        }
        if ($result === 'repeat') {
            $counts['repeats_attached']++;
        }
        if ($result === 'review' || $result === 'review_created') {
            $counts['reviews_opened']++;
        }
        if ($result === 'review_created') {
            $counts['leads_created']++;
        }
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function log(MetaConnection $connection, string $status, array $counts, ?string $message): void
    {
        MetaSyncLog::query()->create([
            'meta_connection_id' => $connection->id,
            'status' => $status,
            'campaigns_seen' => $counts['campaigns_seen'],
            'leads_created' => $counts['leads_created'],
            'repeats_attached' => $counts['repeats_attached'],
            'reviews_opened' => $counts['reviews_opened'],
            'message' => $message,
        ]);
    }

    /**
     * @return array{fields: array<string, string>, raw: list<array{name: string, value: string}>}
     */
    private function answers(mixed $fieldData): array
    {
        $fields = [];
        $raw = [];
        foreach (is_array($fieldData) ? $fieldData : [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = (string) ($item['name'] ?? '');
            $value = trim(implode(', ', array_map('strval', $item['values'] ?? [])));
            $raw[] = ['name' => $name, 'value' => $value];
            $key = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $name));
            if ($key !== '') {
                $fields[$key] = $value;
            }
        }

        return ['fields' => $fields, 'raw' => $raw];
    }

    /**
     * @param  array{fields: array<string, string>, raw: list<array{name: string, value: string}>}  $answers
     * @param  list<string>  $needles
     */
    private function pick(array $answers, array $needles): ?string
    {
        foreach ($needles as $needle) {
            $needle = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $needle));
            if ($needle === '') {
                continue;
            }
            if (array_key_exists($needle, $answers['fields']) && $answers['fields'][$needle] !== '') {
                return $answers['fields'][$needle];
            }
        }

        foreach ($answers['fields'] as $key => $value) {
            if ($value === '') {
                continue;
            }
            foreach ($needles as $needle) {
                $needle = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $needle));
                if ($needle === '' || $needle === 'name') {
                    continue;
                }
                if (str_contains($key, $needle)) {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * @param  array{fields: array<string, string>, raw: list<array{name: string, value: string}>}  $answers
     */
    private function unmapped(array $answers, ?string $budgetText): string
    {
        $used = ['fullname', 'name', 'firstname', 'first_name', 'lastname', 'last_name', 'email', 'phonenumber', 'phone', 'mobile', 'city', 'jobtitle', 'job_title', 'budget', 'expectedinvestment', 'investment', 'firstventure'];
        $lines = [];
        foreach ($answers['raw'] as $item) {
            $key = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $item['name']));
            $known = false;
            foreach ($used as $needle) {
                $needle = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $needle));
                if ($key === $needle || ($needle !== '' && str_contains($key, $needle))) {
                    $known = true;
                    break;
                }
            }
            if (! $known && $item['value'] !== '') {
                $lines[] = $item['name'].': '.$item['value'];
            }
        }
        if ($budgetText !== null && $budgetText !== '') {
            $lines[] = 'Budget: '.$budgetText;
        }

        return implode("\n", $lines);
    }

    private function money(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $stripped = str_replace([',', ' ', '₹', '$', '€'], '', trim($value));
        if ($stripped === '' || ! is_numeric($stripped)) {
            return null;
        }

        return $stripped;
    }

    private function guardMetaError(RuntimeException $exception): void
    {
        $message = strtolower($exception->getMessage());
        if (str_contains($message, 'permission') || str_contains($message, 'oauth') || str_contains($exception->getMessage(), '(#200)')) {
            throw $exception;
        }
    }

    private function platform(string $adSetName, ?string $metaPlatform): string
    {
        $name = strtolower($adSetName);
        if (str_contains($name, 'instagram') || str_contains($name, 'insta')) {
            return 'instagram';
        }
        if (str_contains($name, 'facebook') || preg_match('/\bfb\b/', $name)) {
            return 'facebook';
        }
        if ($metaPlatform === 'ig') {
            return 'instagram';
        }

        return 'facebook';
    }

    /**
     * @param  array{fields: array<string, string>, raw: list<array{name: string, value: string}>}  $answers
     */
    private function summary(array $answers, string $campaign, string $adSet, string $ad): string
    {
        $lines = [];
        if ($campaign !== '') {
            $lines[] = 'Campaign: '.$campaign;
        }
        if ($adSet !== '') {
            $lines[] = 'Ad set: '.$adSet;
        }
        if ($ad !== '') {
            $lines[] = 'Ad: '.$ad;
        }
        foreach ($answers['raw'] as $item) {
            if ($item['value'] !== '') {
                $lines[] = $item['name'].': '.$item['value'];
            }
        }

        return implode("\n", $lines);
    }
}
