<?php

namespace WCFLabs\AiLedger\Console\Commands;

use Illuminate\Console\Command;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class StatusCommand extends Command
{
    protected $signature = 'ai-ledger:status';

    protected $description = 'Show ai-log status and statistics';

    public function handle(StorageDriver $driver): int
    {
        $driver_name = config('ai-ledger.driver', 'database');
        $total = $driver->totalCount();
        $oldest = $driver->oldestRecord();
        $enabled = config('ai-ledger.enabled', true) ? 'Yes' : 'No';
        $pruningEnabled = config('ai-ledger.pruning.enabled', true) ? 'Yes' : 'No';

        $this->table(['Key', 'Value'], [
            ['Driver', $driver_name],
            ['Enabled', $enabled],
            ['Total Invocations', number_format($total)],
            ['Oldest Record', $oldest ? $oldest->format('Y-m-d H:i:s') : 'N/A'],
            ['Pruning', $pruningEnabled],
            ['Retention Days', config('ai-ledger.pruning.days', 30)],
        ]);

        if ($driver_name === 'file') {
            $path = config('ai-ledger.drivers.file.path');
            $size = $this->directorySize($path);
            $this->line("Log directory: {$path} ({$size})");
        }

        return self::SUCCESS;
    }

    private function directorySize(string $path): string
    {
        if (! is_dir($path)) {
            return '0 B';
        }

        $bytes = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $bytes += $file->getSize();
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}
