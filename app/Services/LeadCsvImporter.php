<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\User;
use App\Support\Normalizer;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeadCsvImporter
{
    public function __construct(
        private DuplicateLeadDetector $duplicates,
        private LeadRoundRobinService $roundRobin,
    ) {}

    /**
     * @return list<list<string>>
     */
    public static function sampleRows(): array
    {
        $rows = [[
            'name',
            'campaign_name',
            'email',
            'mobile',
            'created_date',
            'source',
            'city',
            'description',
        ]];

        $sources = LeadSource::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name');

        foreach ($sources as $index => $source) {
            $number = $index + 1;

            $rows[] = [
                'Sample Lead '.$number,
                'Sample campaign',
                'lead'.$number.'@example.com',
                '98765432'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                '2026-11-27',
                $source,
                'Ahmedabad',
                'Sample description for '.$source,
            ];
        }

        return $rows;
    }

    /**
     * @return array{created: int, updated: int, duplicates: int, skipped: list<array{row: int, reason: string}>}
     */
    public function import(User $actor, string $path, int $businessUnitId, ?int $ownerId = null): array
    {
        if (! $actor->can('leads.create')) {
            throw new RuntimeException('You cannot import leads.');
        }

        if (! $actor->canAccessAllUnits()) {
            $businessUnitId = (int) $actor->business_unit_id;
        }

        if ($actor->seesOnlyOwnedRecords()) {
            $ownerId = $actor->id;
        }

        $fallback = $ownerId
            ? User::query()->whereKey($ownerId)->where('is_active', true)->first()
            : null;
        if ($actor->seesOnlyOwnedRecords() && ! $fallback) {
            throw new RuntimeException('Choose an active owner in this business unit.');
        }
        if ($fallback?->business_unit_id && ! $actor->canAccessAllUnits() && (int) $fallback->business_unit_id !== $businessUnitId) {
            throw new RuntimeException('Choose an active owner in this business unit.');
        }

        $stageId = LeadStage::query()->where('slug', 'new')->value('id');
        if (! $stageId) {
            throw new RuntimeException('The New stage is missing.');
        }

        $sources = LeadSource::query()->where('is_active', true)->get();
        $units = BusinessUnit::query()->where('is_active', true)->get();
        $parsed = $this->rows($path);
        $result = ['created' => 0, 'updated' => 0, 'duplicates' => 0, 'skipped' => []];

        foreach ($parsed as $row) {
            $outcome = $this->importRow(
                $actor,
                $row['values'],
                $row['number'],
                $businessUnitId,
                $fallback,
                (int) $stageId,
                $sources,
                $units,
            );
            if ($outcome['status'] === 'skipped') {
                $result['skipped'][] = ['row' => $row['number'], 'reason' => $outcome['reason']];

                continue;
            }

            $result[$outcome['status']]++;
            if ($outcome['duplicate']) {
                $result['duplicates']++;
            }
        }

        return $result;
    }

    private function ownerIdForRow(User $actor, ?Lead $match, int $rowUnitId, ?User $fallback): int
    {
        if ($actor->seesOnlyOwnedRecords()) {
            return $actor->id;
        }

        if ($match?->owner_id) {
            return (int) $match->owner_id;
        }

        $fallbackId = null;
        if ($fallback && (! $fallback->business_unit_id || (int) $fallback->business_unit_id === $rowUnitId)) {
            $fallbackId = $fallback->id;
        }

        return $this->roundRobin->nextOwnerId($rowUnitId, $fallbackId);
    }

    /**
     * @param  array<string, string>  $values
     * @param  Collection<int, LeadSource>  $sources
     * @param  Collection<int, BusinessUnit>  $units
     * @return array{status: string, reason: string, duplicate: bool}
     */
    private function importRow(
        User $actor,
        array $values,
        int $number,
        int $businessUnitId,
        ?User $fallback,
        int $stageId,
        Collection $sources,
        Collection $units,
    ): array {
        $createdAt = $this->createdAt($values['created_date'] ?? '');
        if (! $createdAt) {
            return ['status' => 'skipped', 'reason' => 'Created time is missing or not a date.', 'duplicate' => false];
        }

        $email = Normalizer::email($values['email'] ?? null);
        $mobile = Normalizer::phone($values['mobile'] ?? null);
        if ($email === null && $mobile === null) {
            return ['status' => 'skipped', 'reason' => 'Enter an email address or a mobile number.', 'duplicate' => false];
        }

        $hasPlatform = array_key_exists('platform', $values);
        $platform = $this->platform($values['platform'] ?? '');
        if ($hasPlatform && $platform === null) {
            return ['status' => 'skipped', 'reason' => 'Source must be fb or ig.', 'duplicate' => false];
        }

        $unit = $this->unit($values['business_unit'] ?? '', $units);
        if (($values['business_unit'] ?? '') !== '' && $unit === null) {
            return ['status' => 'skipped', 'reason' => 'Business unit was not found.', 'duplicate' => false];
        }
        $rowUnitId = $unit?->id ?? $businessUnitId;
        if (! $actor->canAccessAllUnits() && (int) $rowUnitId !== (int) $actor->business_unit_id) {
            return ['status' => 'skipped', 'reason' => 'You cannot import leads into that business unit.', 'duplicate' => false];
        }
        if ($actor->seesOnlyOwnedRecords() && $fallback && $fallback->business_unit_id && (int) $fallback->business_unit_id !== (int) $rowUnitId) {
            return ['status' => 'skipped', 'reason' => 'Choose an owner in this business unit.', 'duplicate' => false];
        }

        $source = null;
        if (($values['source'] ?? '') !== '') {
            $source = $this->source($values['source'], $sources);
        } elseif ($platform !== null) {
            $source = $this->source($platform === 'instagram' ? 'ig' : 'fb', $sources);
        }
        if ($source === null) {
            return ['status' => 'skipped', 'reason' => 'Source was not found.', 'duplicate' => false];
        }
        $rowSourceId = $source->id;

        [$first, $last] = $this->name($values['name'] ?? '');
        $campaign = $this->blank($values['campaign_name'] ?? null);
        $externalId = $this->externalId($values['id'] ?? '');
        $description = $this->description($values);

        $match = null;
        if ($externalId !== null && $platform !== null) {
            $match = Lead::withoutGlobalScopes()
                ->where('external_platform', $platform)
                ->where('external_id', $externalId)
                ->first();
        }

        if ($match && (int) $match->business_unit_id !== (int) $rowUnitId) {
            return ['status' => 'skipped', 'reason' => 'This lead already belongs to another business unit.', 'duplicate' => false];
        }

        $duplicate = $this->duplicates->find($rowUnitId, $email, $mobile, $match?->id);

        try {
            $ownerId = $this->ownerIdForRow($actor, $match, $rowUnitId, $fallback);
        } catch (RuntimeException $exception) {
            return ['status' => 'skipped', 'reason' => $exception->getMessage(), 'duplicate' => false];
        }

        $payload = [
            'business_unit_id' => $rowUnitId,
            'owner_id' => $ownerId,
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'mobile' => $mobile,
            'city' => $this->blank($values['city'] ?? null),
            'country' => 'India',
            'lead_source_id' => $rowSourceId,
            'lead_campaign' => $campaign,
            'campaign_name' => $campaign,
            'lead_stage_id' => $match?->lead_stage_id ?: $stageId,
            'priority' => $match?->priority ?: 'medium',
            'description' => $description,
            'duplicate_of_id' => $duplicate?->id,
            'external_platform' => $platform,
            'external_id' => $externalId,
            'updated_by' => $actor->id,
        ];

        DB::transaction(function () use ($match, $payload, $createdAt, $actor) {
            if ($match) {
                $match->fill($payload);
                $match->created_at = $createdAt;
                $match->save();

                return;
            }

            $lead = new Lead($payload);
            $lead->created_by = $actor->id;
            $lead->created_at = $createdAt;
            $lead->updated_at = $createdAt;
            $lead->save();
        });

        return [
            'status' => $match ? 'updated' : 'created',
            'reason' => '',
            'duplicate' => $duplicate !== null,
        ];
    }

    /**
     * @return list<array{number: int, values: array<string, string>}>
     */
    private function rows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('The CSV file could not be read.');
        }

        $probe = fgets($handle);
        if ($probe === false) {
            fclose($handle);
            throw new RuntimeException('The CSV file is empty.');
        }

        $probe = preg_replace('/^\xEF\xBB\xBF/', '', $probe) ?? $probe;
        $delimiter = substr_count($probe, "\t") > 0 ? "\t" : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException('The CSV file is empty.');
        }

        $headers = array_map(fn ($column) => $this->headerKey((string) $column), $header);
        $rows = [];
        $number = 1;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $number++;
            if ($cells === [null] || (count($cells) === 1 && trim((string) $cells[0]) === '')) {
                continue;
            }

            $values = [];
            foreach ($headers as $index => $key) {
                if ($key === '') {
                    continue;
                }
                $values[$key] = trim((string) ($cells[$index] ?? ''));
            }
            $rows[] = ['number' => $number, 'values' => $values];
        }

        fclose($handle);

        return $rows;
    }

    private function headerKey(string $header): string
    {
        $key = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $key = strtolower(trim($key));
        $key = rtrim($key, '_');

        $key = str_replace([' ', '-'], '_', $key);

        return match (true) {
            in_array($key, ['campaign_name', 'campaign'], true) => 'campaign_name',
            in_array($key, ['phone_number', 'phone', 'mobile'], true) => 'mobile',
            $key === 'email' => 'email',
            in_array($key, ['full_name', 'name'], true) => 'name',
            in_array($key, ['created_time', 'created_date'], true) => 'created_date',
            $key === 'platform' => 'platform',
            $key === 'source' => 'source',
            in_array($key, ['business_unit', 'business_unit_code'], true) => 'business_unit',
            $key === 'city' => 'city',
            $key === 'description' => 'description',
            $key === 'id' => 'id',
            str_contains($key, 'property_owner') || str_contains($key, 'broker') => 'role',
            str_contains($key, 'property_location') || str_contains($key, 'market') => 'location',
            str_contains($key, 'carpet_area') || str_contains($key, 'available_floor') => 'area',
            default => '',
        };
    }

    private function createdAt(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function platform(string $value): ?string
    {
        return match (strtolower(trim($value))) {
            'fb', 'facebook' => 'facebook',
            'ig', 'instagram' => 'instagram',
            default => null,
        };
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    private function name(string $full): array
    {
        $full = trim(preg_replace('/\s+/', ' ', $full) ?? '');
        if ($full === '') {
            return ['Imported lead', null];
        }

        $parts = explode(' ', $full, 2);

        return [$parts[0], $parts[1] ?? null];
    }

    /**
     * @param  array<string, string>  $values
     */
    private function description(array $values): ?string
    {
        $lines = [];
        $direct = $this->blank($values['description'] ?? null);
        if ($direct !== null) {
            $lines[] = $direct;
        }

        $role = $this->oneLine($values['role'] ?? '');
        $location = $this->oneLine($values['location'] ?? '');
        $area = $this->oneLine($values['area'] ?? '');

        if ($role !== '') {
            $lines[] = 'Are you the property owner or a broker/agent?: '.$role;
        }
        if ($location !== '') {
            $lines[] = 'Exact property location / market / sector: '.$location;
        }
        if ($area !== '') {
            $lines[] = 'Available floor and carpet area: '.$area;
        }

        return $lines === [] ? null : implode("\n", $lines);
    }

    /**
     * @param  Collection<int, LeadSource>  $sources
     */
    private function source(string $value, Collection $sources): ?LeadSource
    {
        $needle = strtolower(trim($value));

        $aliases = [
            'fb' => ['fb', 'facebook'],
            'ig' => ['ig', 'instagram'],
        ];

        return $sources->first(function (LeadSource $source) use ($needle, $aliases): bool {
            $slug = strtolower((string) $source->slug);
            $name = strtolower($source->name);

            return $name === $needle
                || $slug === $needle
                || in_array($needle, $aliases[$slug] ?? [], true);
        });
    }

    /**
     * @param  Collection<int, BusinessUnit>  $units
     */
    private function unit(string $value, Collection $units): ?BusinessUnit
    {
        $needle = strtolower(trim($value));
        if ($needle === '') {
            return null;
        }

        return $units->first(function (BusinessUnit $unit) use ($needle): bool {
            return strtolower($unit->code) === $needle || strtolower($unit->name) === $needle;
        });
    }

    private function oneLine(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }

    private function externalId(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return preg_replace('/^[a-z]:/i', '', $value) ?: null;
    }

    private function blank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
