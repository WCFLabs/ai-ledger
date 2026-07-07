<?php

namespace WCFLabs\AiLedger\Console\Commands;

use Illuminate\Console\Command;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class PruneCommand extends Command
{
    protected $signature = 'ai-ledger:prune {--days= : Number of days of records to keep}';

    protected $description = 'Prune ai-log records older than the configured number of days';

    public function handle(StorageDriver $driver): int
    {
        $days = (int) ($this->option('days') ?? config('ai-ledger.pruning.days', 30));

        $count = $driver->prune($days);

        $this->info("Pruned {$count} ai-log records older than {$days} days.");

        return self::SUCCESS;
    }
}
