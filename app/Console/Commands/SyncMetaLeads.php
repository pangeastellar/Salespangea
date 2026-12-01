<?php

namespace App\Console\Commands;

use App\Models\MetaConnection;
use App\Services\Meta\MetaLeadImporter;
use Illuminate\Console\Command;
use RuntimeException;

class SyncMetaLeads extends Command
{
    protected $signature = 'crm:sync-meta-leads {--connection=}';

    protected $description = 'Sync Meta campaigns and import their leads';

    public function handle(MetaLeadImporter $importer): int
    {
        $query = MetaConnection::query()->where('is_enabled', true);
        if ($this->option('connection')) {
            $query->whereKey((int) $this->option('connection'));
        }

        $failed = false;
        foreach ($query->get() as $connection) {
            try {
                $counts = $importer->sync($connection);
                $this->info($connection->page_id.': '.$counts['leads_created'].' new, '.$counts['repeats_attached'].' repeats, '.$counts['reviews_opened'].' reviews.');
            } catch (RuntimeException $exception) {
                $failed = true;
                $this->error($connection->page_id.': '.$exception->getMessage());
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
