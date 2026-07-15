<?php

namespace WCFLabs\AiLedger\Drivers;

use WCFLabs\AiLedger\Contracts\StorageDriver;

final class FileDriver implements StorageDriver
{
    public function __construct(private readonly string $basePath) {}

    public function recordInvocationStarted(string $invocationId, array $data): void
    {
        $this->ensureDirectories();
        $payload = array_merge($data, ['invocation_id' => $invocationId, 'created_at' => now()->toIso8601String()]);
        file_put_contents($this->pendingPath($invocationId), json_encode($payload));
    }

    public function recordInvocationCompleted(string $invocationId, array $data): void
    {
        $pending = $this->readPending($invocationId);
        if (! $pending) {
            return;
        }

        $merged = array_merge($pending, $data, ['updated_at' => now()->toIso8601String()]);
        $this->appendToDaily('invocations', $merged);
        $this->deletePending($invocationId);
    }

    public function recordInvocationFailed(string $invocationId, string $errorMessage): void
    {
        $pending = $this->readPending($invocationId);
        if (! $pending) {
            return;
        }

        $merged = array_merge($pending, ['status' => 'failed', 'error_message' => $errorMessage, 'updated_at' => now()->toIso8601String()]);
        $this->appendToDaily('invocations', $merged);
        $this->deletePending($invocationId);
    }

    public function recordToolCallStarted(string $invocationId, string $toolInvocationId, array $data): void
    {
        $this->ensureDirectories();
        $payload = array_merge($data, ['tool_invocation_id' => $toolInvocationId, 'created_at' => now()->toIso8601String()]);
        file_put_contents($this->pendingToolPath($toolInvocationId), json_encode($payload));
    }

    public function recordToolCallCompleted(string $invocationId, string $toolInvocationId, array $data): void
    {
        $pending = $this->readPendingTool($toolInvocationId);
        if (! $pending) {
            return;
        }

        $merged = array_merge($pending, $data, ['updated_at' => now()->toIso8601String()]);
        $this->appendToDaily('tool-calls', $merged);
        $this->deletePendingTool($toolInvocationId);
    }

    public function recordToolCallFailed(string $invocationId, string $toolInvocationId, string $errorMessage): void
    {
        $pending = $this->readPendingTool($toolInvocationId);
        if (! $pending) {
            return;
        }

        $merged = array_merge($pending, ['status' => 'failed', 'error_message' => $errorMessage, 'updated_at' => now()->toIso8601String()]);
        $this->appendToDaily('tool-calls', $merged);
        $this->deletePendingTool($toolInvocationId);
    }

    public function recordFailover(array $data): void
    {
        $this->appendToDaily('failovers', array_merge($data, ['created_at' => now()->toIso8601String()]));
    }

    public function getInvocations(array $filters = [], int $perPage = 25, int $page = 1): array
    {
        $records = $this->readDailyFiles('invocations', 7);

        return [
            'data' => array_slice($records, ($page - 1) * $perPage, $perPage),
            'total' => count($records),
            'per_page' => $perPage,
            'current_page' => $page,
        ];
    }

    public function getInvocation(string $invocationId): ?array
    {
        $records = $this->readDailyFiles('invocations', 30);

        foreach ($records as $record) {
            if (($record['invocation_id'] ?? null) === $invocationId) {
                return $record;
            }
        }

        return null;
    }

    public function getConversations(array $filters = [], int $perPage = 25, int $page = 1): array
    {
        $grouped = [];

        foreach ($this->readDailyFiles('invocations', 30) as $record) {
            $conversationId = $record['conversation_id'] ?? null;

            if (! $conversationId) {
                continue;
            }

            $tokens = ($record['prompt_tokens'] ?? 0) + ($record['completion_tokens'] ?? 0);
            $attachments = $record['attachments'] ?? [];
            $createdAt = $record['created_at'] ?? null;

            if (! isset($grouped[$conversationId])) {
                $grouped[$conversationId] = [
                    'conversation_id' => $conversationId,
                    'turns' => 0,
                    'total_tokens' => 0,
                    'total_cost_usd' => 0.0,
                    'attachments_count' => 0,
                    'started_at' => $createdAt,
                    'last_activity' => $createdAt,
                ];
            }

            $group = &$grouped[$conversationId];
            $group['turns']++;
            $group['total_tokens'] += $tokens;
            $group['total_cost_usd'] += (float) ($record['estimated_cost_usd'] ?? 0);
            $group['attachments_count'] += is_array($attachments) ? count($attachments) : 0;

            if ($createdAt !== null && ($group['started_at'] === null || $createdAt < $group['started_at'])) {
                $group['started_at'] = $createdAt;
            }
            if ($createdAt !== null && ($group['last_activity'] === null || $createdAt > $group['last_activity'])) {
                $group['last_activity'] = $createdAt;
            }

            unset($group);
        }

        usort($grouped, fn ($a, $b) => ($b['last_activity'] ?? '') <=> ($a['last_activity'] ?? ''));

        return [
            'data' => array_slice($grouped, ($page - 1) * $perPage, $perPage),
            'total' => count($grouped),
            'per_page' => $perPage,
            'current_page' => $page,
        ];
    }

    public function getInvocationsForConversation(string $conversationId): array
    {
        $records = array_values(array_filter(
            $this->readDailyFiles('invocations', 30),
            fn ($r) => ($r['conversation_id'] ?? null) === $conversationId
        ));

        usort($records, fn ($a, $b) => ($a['created_at'] ?? '') <=> ($b['created_at'] ?? ''));

        return $records;
    }

    public function getToolCallsForInvocation(string $invocationId): array
    {
        return array_filter(
            $this->readDailyFiles('tool-calls', 30),
            fn ($r) => ($r['invocation_id'] ?? null) === $invocationId
        );
    }

    public function getToolCall(string $toolInvocationId): ?array
    {
        return null;
    }

    public function getFailoversForInvocation(string $invocationId): array
    {
        return [];
    }

    public function getMetricsSummary(string $period = '24h'): array
    {
        $records = $this->readDailyFiles('invocations', 1);

        return [
            'total_invocations' => count($records),
            'total_cost_usd' => round(array_sum(array_column($records, 'estimated_cost_usd')), 6),
            'avg_duration_ms' => count($records) ? (int) (array_sum(array_column($records, 'duration_ms')) / count($records)) : 0,
            'total_tokens' => (int) array_sum(array_map(fn ($r) => ($r['prompt_tokens'] ?? 0) + ($r['completion_tokens'] ?? 0), $records)),
        ];
    }

    public function getChartData(string $metric, int $days = 14): array
    {
        $records = $this->readDailyFiles('invocations', $days);
        $grouped = [];

        foreach ($records as $record) {
            $date = substr($record['created_at'] ?? '', 0, 10);
            if (! $date) {
                continue;
            }
            $grouped[$date][] = $record;
        }

        return array_map(function ($date, $recs) use ($metric) {
            $value = match ($metric) {
                'cost' => array_sum(array_column($recs, 'estimated_cost_usd')),
                'tokens' => array_sum(array_map(fn ($r) => ($r['prompt_tokens'] ?? 0) + ($r['completion_tokens'] ?? 0), $recs)),
                default => count($recs),
            };

            return ['date' => $date, 'value' => (float) $value];
        }, array_keys($grouped), $grouped);
    }

    public function prune(int $olderThanDays): int
    {
        $cutoff = now()->subDays($olderThanDays);
        $deleted = 0;

        foreach (['invocations', 'tool-calls', 'failovers'] as $type) {
            $dir = $this->basePath.'/'.$type;
            if (! is_dir($dir)) {
                continue;
            }
            foreach (glob($dir.'/*.jsonl') as $file) {
                $date = basename($file, '.jsonl');
                if ($date < $cutoff->format('Y-m-d')) {
                    $deleted += count(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
                    unlink($file);
                }
            }
        }

        // Clean up stale pending files
        $pendingDir = $this->basePath.'/pending';
        if (is_dir($pendingDir)) {
            foreach (glob($pendingDir.'/*.json') as $file) {
                if (filemtime($file) < $cutoff->timestamp) {
                    unlink($file);
                }
            }
        }

        return $deleted;
    }

    public function clear(): void
    {
        foreach (['invocations', 'tool-calls', 'failovers', 'pending'] as $dir) {
            $path = $this->basePath.'/'.$dir;
            if (! is_dir($path)) {
                continue;
            }
            array_map('unlink', glob($path.'/*'));
        }
    }

    public function totalCount(): int
    {
        return count($this->readDailyFiles('invocations', 365));
    }

    public function oldestRecord(): ?\DateTimeInterface
    {
        $dir = $this->basePath.'/invocations';
        if (! is_dir($dir)) {
            return null;
        }

        $files = glob($dir.'/*.jsonl');
        if (empty($files)) {
            return null;
        }

        sort($files);
        $date = basename($files[0], '.jsonl');

        return new \DateTime($date);
    }

    private function ensureDirectories(): void
    {
        foreach (['pending', 'invocations', 'tool-calls', 'failovers'] as $dir) {
            $path = $this->basePath.'/'.$dir;
            if (! is_dir($path)) {
                mkdir($path, 0755, true);
            }
        }
    }

    private function pendingPath(string $invocationId): string
    {
        return $this->basePath.'/pending/'.$invocationId.'.json';
    }

    private function pendingToolPath(string $toolInvocationId): string
    {
        return $this->basePath.'/pending/tool-'.$toolInvocationId.'.json';
    }

    private function readPending(string $invocationId): ?array
    {
        $path = $this->pendingPath($invocationId);

        return is_file($path) ? json_decode(file_get_contents($path), true) : null;
    }

    private function readPendingTool(string $toolInvocationId): ?array
    {
        $path = $this->pendingToolPath($toolInvocationId);

        return is_file($path) ? json_decode(file_get_contents($path), true) : null;
    }

    private function deletePending(string $invocationId): void
    {
        $path = $this->pendingPath($invocationId);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function deletePendingTool(string $toolInvocationId): void
    {
        $path = $this->pendingToolPath($toolInvocationId);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function appendToDaily(string $type, array $data): void
    {
        $file = $this->basePath.'/'.$type.'/'.now()->format('Y-m-d').'.jsonl';
        file_put_contents($file, json_encode($data).PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /** @return array<int, array<string, mixed>> */
    private function readDailyFiles(string $type, int $days): array
    {
        $dir = $this->basePath.'/'.$type;
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir.'/*.jsonl');
        if (empty($files)) {
            return [];
        }

        rsort($files); // newest first
        $cutoff = now()->subDays($days)->format('Y-m-d');
        $records = [];

        foreach ($files as $file) {
            if (basename($file, '.jsonl') < $cutoff) {
                break;
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach (array_reverse($lines) as $line) {
                $decoded = json_decode($line, true);
                if ($decoded) {
                    $records[] = $decoded;
                }
            }
        }

        return $records;
    }
}
