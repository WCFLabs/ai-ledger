<?php

namespace WCFLabs\AiLedger\Contracts;

interface StorageDriver
{
    public function recordInvocationStarted(string $invocationId, array $data): void;

    public function recordInvocationCompleted(string $invocationId, array $data): void;

    public function recordInvocationFailed(string $invocationId, string $errorMessage): void;

    public function recordToolCallStarted(string $invocationId, string $toolInvocationId, array $data): void;

    public function recordToolCallCompleted(string $invocationId, string $toolInvocationId, array $data): void;

    public function recordToolCallFailed(string $invocationId, string $toolInvocationId, string $errorMessage): void;

    public function recordFailover(array $data): void;

    /** @return array{data: array<int, array<string, mixed>>, total: int, per_page: int, current_page: int} */
    public function getInvocations(array $filters = [], int $perPage = 25, int $page = 1): array;

    /** @return array<string, mixed>|null */
    public function getInvocation(string $invocationId): ?array;

    /** @return array{data: array<int, array<string, mixed>>, total: int, per_page: int, current_page: int} */
    public function getConversations(array $filters = [], int $perPage = 25, int $page = 1): array;

    /** @return array<int, array<string, mixed>> */
    public function getInvocationsForConversation(string $conversationId): array;

    /** @return array<int, array<string, mixed>> */
    public function getToolCallsForInvocation(string $invocationId): array;

    /** @return array<string, mixed>|null */
    public function getToolCall(string $toolInvocationId): ?array;

    /** @return array<int, array<string, mixed>> */
    public function getFailoversForInvocation(string $invocationId): array;

    /** @return array<string, mixed> */
    public function getMetricsSummary(string $period = '24h'): array;

    /** @return array<int, array{date: string, value: float}> */
    public function getChartData(string $metric, int $days = 14): array;

    public function prune(int $olderThanDays): int;

    public function clear(): void;

    public function totalCount(): int;

    public function oldestRecord(): ?\DateTimeInterface;
}
