<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeadRoundRobinService
{
    public function nextOwnerId(int $businessUnitId, ?int $fallbackOwnerId = null): int
    {
        return DB::transaction(function () use ($businessUnitId, $fallbackOwnerId) {
            $unit = BusinessUnit::query()->whereKey($businessUnitId)->lockForUpdate()->first();
            if (! $unit) {
                throw new RuntimeException('Business unit was not found.');
            }

            if (! $unit->assignsLeadsRoundRobin()) {
                return $this->fallbackOwnerId($fallbackOwnerId);
            }

            $execIds = User::query()
                ->role(Roles::SALES_EXECUTIVE)
                ->where('is_active', true)
                ->where('business_unit_id', $businessUnitId)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if ($execIds === []) {
                return $this->fallbackOwnerId($fallbackOwnerId);
            }

            $next = $this->nextExecutiveId($execIds, (int) ($unit->lead_round_robin_user_id ?? 0));
            $unit->forceFill(['lead_round_robin_user_id' => $next])->save();

            return $next;
        });
    }

    /**
     * @param  list<int>  $execIds
     */
    private function nextExecutiveId(array $execIds, int $lastId): int
    {
        if ($lastId === 0) {
            return $execIds[0];
        }

        foreach ($execIds as $index => $id) {
            if ($id === $lastId) {
                return $execIds[($index + 1) % count($execIds)];
            }
        }

        foreach ($execIds as $id) {
            if ($id > $lastId) {
                return $id;
            }
        }

        return $execIds[0];
    }

    private function fallbackOwnerId(?int $fallbackOwnerId): int
    {
        $fallback = $fallbackOwnerId
            ? User::query()->whereKey($fallbackOwnerId)->where('is_active', true)->value('id')
            : null;

        if (! $fallback) {
            throw new RuntimeException('No active Sales Executive is available in this business unit.');
        }

        return (int) $fallback;
    }
}
