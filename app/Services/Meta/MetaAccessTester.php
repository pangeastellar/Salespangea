<?php

namespace App\Services\Meta;

use App\Models\MetaConnection;
use RuntimeException;

class MetaAccessTester
{
    /**
     * Read one real lead so a missing permission fails before any CRM import.
     *
     * @return array{page_name: string, form_name: string, lead_id: string, created_time: string}
     */
    public function probe(MetaConnection $connection): array
    {
        $graph = new MetaGraphClient($connection);
        $page = $graph->get($connection->page_id, ['fields' => 'id,name,access_token']);
        $forms = $graph->get($connection->page_id.'/leadgen_forms', [
            'fields' => 'id,name,status',
            'limit' => 5,
        ], true);
        $form = $forms['data'][0] ?? null;
        if (! is_array($form) || empty($form['id'])) {
            throw new RuntimeException('This Page has no lead forms.');
        }

        $leads = $graph->get($form['id'].'/leads', [
            'fields' => 'id,created_time,field_data',
            'limit' => 1,
        ], true);
        $lead = $leads['data'][0] ?? null;
        if (! is_array($lead) || empty($lead['id'])) {
            throw new RuntimeException('The first lead form has no leads yet.');
        }

        return [
            'page_name' => (string) ($page['name'] ?? ''),
            'form_name' => (string) ($form['name'] ?? ''),
            'lead_id' => (string) $lead['id'],
            'created_time' => (string) ($lead['created_time'] ?? ''),
        ];
    }
}
