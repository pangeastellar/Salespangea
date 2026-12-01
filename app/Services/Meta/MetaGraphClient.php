<?php

namespace App\Services\Meta;

use App\Models\MetaConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaGraphClient
{
    private ?string $pageAccessToken = null;

    public function __construct(private MetaConnection $connection) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = [], bool $asPage = false): array
    {
        $version = $this->connection->graph_version ?: 'v26.0';
        $url = 'https://graph.facebook.com/'.$version.'/'.ltrim($path, '/');

        try {
            $response = Http::timeout(25)->acceptJson()->get($url, array_merge($query, [
                'access_token' => $asPage ? $this->pageAccessToken() : $this->connection->access_token,
            ]));
        } catch (ConnectionException) {
            throw new RuntimeException('Meta could not be reached.');
        }

        return $this->decode($response->status(), $response->json());
    }

    /**
     * Lead forms and lead rows reject a System User token. Facebook returns a Page token
     * when that System User is assigned to the Page.
     */
    public function pageAccessToken(): string
    {
        if (is_string($this->pageAccessToken) && $this->pageAccessToken !== '') {
            return $this->pageAccessToken;
        }

        $pageId = trim((string) $this->connection->page_id);
        if ($pageId === '') {
            throw new RuntimeException('Enter the Facebook Page ID before testing the connection.');
        }

        try {
            $page = $this->get($pageId, ['fields' => 'id,name,access_token']);
        } catch (RuntimeException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'page access token')) {
                throw new RuntimeException('Facebook requires a Page access token for lead forms. In Meta Business Settings, assign this System User to the Facebook Page with the Leads access task, then test again.');
            }

            throw $exception;
        }

        $token = $page['access_token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Meta did not return a Page access token. In Meta Business Settings, assign this System User to the Facebook Page with the Leads access task, then test again.');
        }

        return $this->pageAccessToken = $token;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    public function collect(string $path, array $query = [], bool $asPage = false): array
    {
        $query['limit'] = $query['limit'] ?? 100;
        $payload = $this->get($path, $query, $asPage);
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
