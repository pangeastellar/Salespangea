<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\ReferenceSequence;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    public function next(int $businessUnitId, string $type): string
    {
        return DB::transaction(function () use ($businessUnitId, $type): string {
            $year = (int) now()->year;

            $sequence = ReferenceSequence::query()->firstOrCreate([
                'business_unit_id' => $businessUnitId,
                'type' => $type,
                'year' => $year,
            ], [
                'last_number' => 0,
            ]);

            $sequence = ReferenceSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
            $sequence->last_number++;
            $sequence->save();

            $code = BusinessUnit::query()->whereKey($businessUnitId)->value('code') ?? 'CRM';
            $prefix = match ($type) {
                'account' => 'AC',
                'agent' => 'AG',
                'property' => 'PR',
                'opportunity' => 'OP',
                'activity' => 'ACT',
                default => 'LD',
            };

            return sprintf('%s-%s-%d-%05d', $prefix, $code, $year, $sequence->last_number);
        });
    }
}
