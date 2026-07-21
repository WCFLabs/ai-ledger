<?php

namespace WCFLabs\AiLedger\Drivers;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class DatabaseDriver implements StorageDriver
{
    public function __construct(private readonly ?string $connection = null) {}

    public function recordInvocationStarted(string $invocationId, array $data): void
    {
        $this->db()->table('ai_ledger_invocations')->insert(array_merge($data, [
            'invocation_id' => $invocationId,
            'tags' => isset($data['tags']) ? json_encode($data['tags']) : null,
            'messages' => isset($data['messages']) ? json_encode($data['messages']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function recordInvocationCompleted(string $invocationId, array $data): void
    {
        $update = array_merge($data, ['updated_at' => now()]);

        if (isset($update['citations'])) {
            $update['citations'] = json_encode($update['citations']);
        }

        $this->db()->table('ai_ledger_invocations')
            ->where('invocation_id', $invocationId)
            ->update($update);
    }

    public function recordInvocationFailed(string $invocationId, string $errorMessage): void
    {
        $this->db()->table('ai_ledger_invocations')
            ->where('invocation_id', $invocationId)
            ->update(['status' => 'failed', 'updated_at' => now()]);
    }

    public function recordToolCallStarted(string $invocationId, string $toolInvocationId, array $data): void
    {
        $this->db()->table('ai_ledger_tool_calls')->insert(array_merge($data, [
            'tool_invocation_id' => $toolInvocationId,
            'arguments' => isset($data['arguments']) ? json_encode($data['arguments']) : null,
            'tags' => isset($data['tags']) ? json_encode($data['tags']) : null,
            'context' => isset($data['context']) ? json_encode($data['context']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function recordToolCallCompleted(string $invocationId, string $toolInvocationId, array $data): void
    {
        $this->db()->table('ai_ledger_tool_calls')
            ->where('tool_invocation_id', $toolInvocationId)
            ->update(array_merge($data, ['updated_at' => now()]));
    }

    public function recordToolCallFailed(string $invocationId, string $toolInvocationId, string $errorMessage): void
    {
        $this->db()->table('ai_ledger_tool_calls')
            ->where('tool_invocation_id', $toolInvocationId)
            ->update(['status' => 'failed', 'updated_at' => now()]);
    }

    public function recordFailover(array $data): void
    {
        $this->db()->table('ai_ledger_failovers')->insert(array_merge($data, [
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function getInvocations(array $filters = [], int $perPage = 25, int $page = 1): array
    {
        $query = $this->db()->table('ai_ledger_invocations')->orderByDesc('created_at');

        if (! empty($filters['agent_class'])) {
            $query->where('agent_class', 'like', '%'.$filters['agent_class'].'%');
        }
        if (! empty($filters['model'])) {
            $query->where('model', 'like', '%'.$filters['model'].'%');
        }
        if (! empty($filters['provider'])) {
            $query->where('provider', $filters['provider']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['user_id']) && $filters['user_id'] !== '') {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $total = $query->count();
        $records = $query->offset(($page - 1) * $perPage)->limit($perPage)->get()->toArray();

        return [
            'data' => array_map(fn ($r) => (array) $r, $records),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
        ];
    }

    public function getInvocation(string $invocationId): ?array
    {
        $record = $this->db()->table('ai_ledger_invocations')
            ->where('invocation_id', $invocationId)
            ->first();

        return $record ? (array) $record : null;
    }

    public function getToolCallsForInvocation(string $invocationId): array
    {
        return $this->db()->table('ai_ledger_tool_calls')
            ->where('invocation_id', $invocationId)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($r) => (array) $r)
            ->toArray();
    }

    public function getToolCall(string $toolInvocationId): ?array
    {
        $record = $this->db()->table('ai_ledger_tool_calls')
            ->where('tool_invocation_id', $toolInvocationId)
            ->first();

        return $record ? (array) $record : null;
    }

    public function getFailoversForInvocation(string $invocationId): array
    {
        return $this->db()->table('ai_ledger_failovers')
            ->where('invocation_id', $invocationId)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($r) => (array) $r)
            ->toArray();
    }

    public function getMetricsSummary(string $period = '24h'): array
    {
        $since = match ($period) {
            '1h' => now()->subHour(),
            '24h' => now()->subDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->subDay(),
        };

        $row = $this->db()->table('ai_ledger_invocations')
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as total_invocations, SUM(estimated_cost_usd) as total_cost_usd, AVG(duration_ms) as avg_duration_ms, SUM(prompt_tokens + completion_tokens) as total_tokens')
            ->first();

        return [
            'total_invocations' => (int) ($row->total_invocations ?? 0),
            'total_cost_usd' => round((float) ($row->total_cost_usd ?? 0), 6),
            'avg_duration_ms' => (int) ($row->avg_duration_ms ?? 0),
            'total_tokens' => (int) ($row->total_tokens ?? 0),
        ];
    }

    public function getChartData(string $metric, int $days = 14): array
    {
        $column = match ($metric) {
            'cost' => 'SUM(estimated_cost_usd)',
            'tokens' => 'SUM(prompt_tokens + completion_tokens)',
            'duration' => 'AVG(duration_ms)',
            default => 'COUNT(*)',
        };

        $rows = $this->db()->table('ai_ledger_invocations')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw("DATE(created_at) as date, {$column} as value")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return $rows->map(fn ($r) => ['date' => $r->date, 'value' => (float) $r->value])->toArray();
    }

    public function prune(int $olderThanDays): int
    {
        $cutoff = now()->subDays($olderThanDays);

        $invocations = $this->db()->table('ai_ledger_invocations')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->db()->table('ai_ledger_tool_calls')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->db()->table('ai_ledger_failovers')
            ->where('created_at', '<', $cutoff)
            ->delete();

        return $invocations;
    }

    public function clear(): void
    {
        $this->db()->table('ai_ledger_invocations')->truncate();
        $this->db()->table('ai_ledger_tool_calls')->truncate();
        $this->db()->table('ai_ledger_failovers')->truncate();
    }

    public function totalCount(): int
    {
        return (int) $this->db()->table('ai_ledger_invocations')->count();
    }

    public function oldestRecord(): ?\DateTimeInterface
    {
        $row = $this->db()->table('ai_ledger_invocations')->orderBy('created_at')->first();

        return $row ? new \DateTime($row->created_at) : null;
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }
}
