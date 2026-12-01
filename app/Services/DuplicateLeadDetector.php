<?php

namespace App\Services;

use App\Models\Lead;

class DuplicateLeadDetector
{
    public function find(int $businessUnitId, ?string $email, ?string $mobile, ?int $ignoreId = null): ?Lead
    {
        if ($email === null && $mobile === null) {
            return null;
        }

        return Lead::withoutGlobalScopes()
            ->where('business_unit_id', $businessUnitId)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where(function ($query) use ($email, $mobile) {
                if ($email !== null) {
                    $query->orWhere('email', $email);
                }
                if ($mobile !== null) {
                    $query->orWhere('mobile', $mobile);
                }
            })
            ->first();
    }

    public function findByEmail(int $businessUnitId, ?string $email): ?Lead
    {
        if ($email === null) {
            return null;
        }

        return Lead::withoutGlobalScopes()
            ->where('business_unit_id', $businessUnitId)
            ->where('email', $email)
            ->first();
    }

    public function findByMobile(int $businessUnitId, ?string $mobile): ?Lead
    {
        if ($mobile === null) {
            return null;
        }

        return Lead::withoutGlobalScopes()
            ->where('business_unit_id', $businessUnitId)
            ->where('mobile', $mobile)
            ->first();
    }
}
