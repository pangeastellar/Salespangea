<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class IndiaLocationService
{
    public const OTHER = 'Other';

    /**
     * @return list<string>
     */
    public function states(): array
    {
        return $this->remember('india.states', function (): array {
            $response = Http::timeout(15)->acceptJson()->get(
                'https://countriesnow.space/api/v0.1/countries/states/q',
                ['country' => 'India'],
            );

            if (! $response->successful() || $response->json('error') === true) {
                return [];
            }

            return collect($response->json('data.states') ?? [])
                ->pluck('name')
                ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                ->unique()
                ->sort()
                ->values()
                ->all();
        });
    }

    /**
     * @return list<string>
     */
    public function cities(string $state): array
    {
        $state = trim($state);

        if ($state === '') {
            return [];
        }

        return $this->remember('india.cities.'.md5($state), function () use ($state): array {
            $response = Http::timeout(15)->acceptJson()->post(
                'https://countriesnow.space/api/v0.1/countries/state/cities',
                ['country' => 'India', 'state' => $state],
            );

            if (! $response->successful() || $response->json('error') === true) {
                return [];
            }

            return collect($response->json('data') ?? [])
                ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
                ->unique()
                ->sort()
                ->values()
                ->all();
        });
    }

    /**
     * @param  callable(): list<string>  $fetch
     * @return list<string>
     */
    private function remember(string $key, callable $fetch): array
    {
        $cached = Cache::get($key);

        if (is_array($cached) && $cached !== []) {
            return array_values($cached);
        }

        try {
            $names = $fetch();
        } catch (Throwable) {
            return [];
        }

        if ($names !== []) {
            Cache::put($key, $names, now()->addDays(7));
        }

        return $names;
    }
}
