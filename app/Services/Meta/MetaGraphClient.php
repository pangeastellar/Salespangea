<?php

namespace App\Services\Meta;

use App\Models\MetaConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaGraphClient
{
    public function __construct(private MetaConnection $connection) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $version = $this->connection->graph_version ?: 'v26.0';
        $url = 'https://graph.facebook.com/'.$version.'/'.ltrim($path, '/');

        try {
            $response = Http::timeout(25)->acceptJson()->get($url, array_merge($query, [
                'access_token' => $this->connection->access_token,
            ]));
        } catch (ConnectionException) {
            throw new RuntimeException('Meta could not be reached.');
        }

        return $this->decode($response->status(), $response->json());
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    public function collect(string $path, array $query = []): array
    {
        $query['limit'] = $query['limit'] ?? 100;
        $payload = $this->get($path, $query);
        $rows = $payload['data'] ?? [];
        $next = $payload['paging']['next'] ?? null;
        $guard = 0;

        while (is_string($next) && $next !== '' && $guard < 25) {
            $guard++;
            try {
                $response = Http::timeout(25)->acceptJson()->get($next);
            } catch (ConnectionException) {
                throw new RuntimeException('Meta could not be reached.');
            }
            $payload = $this->decode($response->status(), $response->json());
            $rows = array_merge($rows, $payload['data'] ?? []);
            $next = $payload['paging']['next'] ?? null;
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(int $status, mixed $json): array
    {
        $body = is_array($json) ? $json : [];

        if ($status >= 400 || isset($body['error'])) {
            $message = $body['error']['message'] ?? null;
            throw new RuntimeException(is_string($message) && $message !== '' ? $message : 'Meta returned HTTP '.$status.'.');
        }

        return $body;
    }
}
