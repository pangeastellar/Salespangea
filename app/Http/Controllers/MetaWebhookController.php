<?php

namespace App\Http\Controllers;

use App\Models\MetaConnection;
use App\Services\Meta\MetaLeadImporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class MetaWebhookController extends Controller
{
    public function __invoke(Request $request, MetaLeadImporter $importer): Response
    {
        if ($request->isMethod('GET')) {
            return $this->challenge($request);
        }

        $body = $request->getContent();
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        $matched = $this->connectionsForSignature($body, $signature);
        if ($matched === []) {
            return response('Forbidden', 403);
        }

        $payload = json_decode($body, true);
        if (! is_array($payload)) {
            return response('Forbidden', 403);
        }

        foreach ($payload['entry'] ?? [] as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $pageId = (string) ($entry['id'] ?? '');
            $connection = $matched[$pageId] ?? null;
            if (! $connection) {
                continue;
            }
            foreach ($entry['changes'] ?? [] as $change) {
                if (! is_array($change) || ($change['field'] ?? null) !== 'leadgen') {
                    continue;
                }
                $leadgenId = (string) ($change['value']['leadgen_id'] ?? '');
                $changePage = (string) ($change['value']['page_id'] ?? $pageId);
                if ($leadgenId === '' || $changePage !== $connection->page_id) {
                    continue;
                }
                try {
                    $importer->importWebhookLead($connection, $leadgenId);
                } catch (RuntimeException) {
                    return response('Meta could not be read.', 502);
                }
            }
        }

        return response('OK', 200);
    }

    private function challenge(Request $request): Response
    {
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

        if ($mode !== 'subscribe' || $token === '' || $challenge === '') {
            return response('Forbidden', 403);
        }

        foreach (MetaConnection::query()->whereNotNull('webhook_verify_token')->get() as $connection) {
            $stored = (string) $connection->webhook_verify_token;
            if ($stored !== '' && hash_equals($stored, $token)) {
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }
        }

        return response('Forbidden', 403);
    }

    /**
     * @return array<string, MetaConnection>
     */
    private function connectionsForSignature(string $body, string $signature): array
    {
        if ($signature === '' || $body === '') {
            return [];
        }

        $matched = [];
        foreach (MetaConnection::query()->whereNotNull('app_secret')->get() as $connection) {
            $secret = (string) $connection->app_secret;
            if ($secret === '') {
                continue;
            }
            $expected = 'sha256='.hash_hmac('sha256', $body, $secret);
            if (hash_equals($expected, $signature)) {
                $matched[$connection->page_id] = $connection;
            }
        }

        return $matched;
    }
}
