<?php

namespace WCFLabs\AiLedger\Console\Commands;

use Illuminate\Console\Command;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class ClearCommand extends Command
{
    protected $signature = 'ai-ledger:clear {--force : Skip confirmation}';

    protected $description = 'Clear all ai-log records';

    public function handle(StorageDriver $driver): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete all ai-log records. Continue?')) {
            return self::FAILURE;
        }

        $driver->clear();

        $this->info('All ai-log records have been cleared.');

        return self::SUCCESS;
    }
}
