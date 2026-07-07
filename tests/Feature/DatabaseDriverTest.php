<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use WCFLabs\AiLedger\Contracts\StorageDriver;

function invocationData(array $overrides = []): array
{
    return array_merge([
        'agent_class' => 'App\Ai\TestAgent',
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4',
        'prompt' => 'Hello',
        'is_streaming' => 0,
        'tags' => null,
        'user_id' => null,
        'status' => 'started',
    ], $overrides);
}

function toolCallData(string $invocationId, array $overrides = []): array
{
    return array_merge([
        'invocation_id' => $invocationId,
        'tool_type' => 'agent',
        'agent_class' => 'App\Ai\TestAgent',
        'tool_class' => 'App\Ai\Tools\TestTool',
        'tool_name' => 'TestTool',
        'status' => 'started',
    ], $overrides);
}

// --- Invocations ---

it('records an invocation as started', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);

    $driver->recordInvocationStarted($id, invocationData());

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    expect($record)->not->toBeNull();
    expect($record->status)->toBe('started');
    expect($record->agent_class)->toBe('App\Ai\TestAgent');
    expect($record->provider)->toBe('anthropic');
});

it('records an invocation as completed', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($id, invocationData());

    $driver->recordInvocationCompleted($id, [
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4',
        'response_text' => 'World',
        'prompt_tokens' => 100,
        'completion_tokens' => 50,
        'estimated_cost_usd' => 0.001050,
        'duration_ms' => 234,
        'status' => 'completed',
        'steps_count' => 1,
    ]);

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    expect($record->status)->toBe('completed');
    expect((int) $record->prompt_tokens)->toBe(100);
    expect((int) $record->completion_tokens)->toBe(50);
    expect($record->response_text)->toBe('World');
    expect((int) $record->duration_ms)->toBe(234);
});

it('records an invocation as failed', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($id, invocationData());

    $driver->recordInvocationFailed($id, 'Something went wrong');

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('status'))->toBe('failed');
});

it('records a failover', function () {
    $driver = app(StorageDriver::class);

    $driver->recordFailover([
        'invocation_id' => (string) Str::uuid(),
        'agent_class' => 'App\Ai\TestAgent',
        'from_provider' => 'anthropic',
        'from_model' => 'claude-sonnet-4',
        'exception_class' => 'RuntimeException',
        'exception_message' => 'Provider unavailable',
    ]);

    expect(DB::table('ai_ledger_failovers')->count())->toBe(1);
    expect(DB::table('ai_ledger_failovers')->first()->from_provider)->toBe('anthropic');
});

// --- Tool Calls ---

it('records a tool call as started', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($invocationId, invocationData());

    $driver->recordToolCallStarted($invocationId, $toolId, toolCallData($invocationId));

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record)->not->toBeNull();
    expect($record->status)->toBe('started');
    expect($record->tool_type)->toBe('agent');
});

it('records a tool call as completed', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($invocationId, invocationData());
    $driver->recordToolCallStarted($invocationId, $toolId, toolCallData($invocationId));

    $driver->recordToolCallCompleted($invocationId, $toolId, [
        'result' => 'tool output',
        'duration_ms' => 42,
        'status' => 'completed',
    ]);

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record->status)->toBe('completed');
    expect($record->result)->toBe('tool output');
    expect((int) $record->duration_ms)->toBe(42);
});

it('records a tool call as failed', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($invocationId, invocationData());
    $driver->recordToolCallStarted($invocationId, $toolId, toolCallData($invocationId));

    $driver->recordToolCallFailed($invocationId, $toolId, 'Tool crashed');

    expect(DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->value('status'))->toBe('failed');
});

// --- Queries ---

it('paginates getInvocations correctly', function () {
    $driver = app(StorageDriver::class);
    foreach (range(1, 5) as $i) {
        $driver->recordInvocationStarted((string) Str::uuid(), invocationData());
    }

    $result = $driver->getInvocations([], 3, 1);

    expect($result['total'])->toBe(5);
    expect($result['per_page'])->toBe(3);
    expect($result['current_page'])->toBe(1);
    expect(count($result['data']))->toBe(3);
});

it('filters getInvocations by status', function () {
    $driver = app(StorageDriver::class);
    $id1 = (string) Str::uuid();
    $id2 = (string) Str::uuid();
    $driver->recordInvocationStarted($id1, invocationData(['status' => 'started']));
    $driver->recordInvocationStarted($id2, invocationData(['status' => 'started']));
    $driver->recordInvocationCompleted($id1, ['status' => 'completed', 'steps_count' => 1]);

    $result = $driver->getInvocations(['status' => 'completed']);

    expect($result['total'])->toBe(1);
    expect($result['data'][0]['invocation_id'])->toBe($id1);
});

it('filters getInvocations by agent_class', function () {
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted((string) Str::uuid(), invocationData(['agent_class' => 'App\Ai\SpecialAgent']));
    $driver->recordInvocationStarted((string) Str::uuid(), invocationData(['agent_class' => 'App\Ai\OtherAgent']));

    $result = $driver->getInvocations(['agent_class' => 'Special']);

    expect($result['total'])->toBe(1);
    expect($result['data'][0]['agent_class'])->toBe('App\Ai\SpecialAgent');
});

it('getInvocation returns the record for a known id', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($id, invocationData());

    $record = $driver->getInvocation($id);

    expect($record)->not->toBeNull();
    expect($record['invocation_id'])->toBe($id);
});

it('getInvocation returns null for an unknown id', function () {
    $driver = app(StorageDriver::class);

    expect($driver->getInvocation((string) Str::uuid()))->toBeNull();
});

it('getToolCallsForInvocation returns tool calls ordered by created_at', function () {
    $invocationId = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($invocationId, invocationData());

    $id1 = (string) Str::uuid();
    $id2 = (string) Str::uuid();
    $driver->recordToolCallStarted($invocationId, $id1, toolCallData($invocationId, ['tool_name' => 'First']));
    $driver->recordToolCallStarted($invocationId, $id2, toolCallData($invocationId, ['tool_name' => 'Second']));

    $calls = $driver->getToolCallsForInvocation($invocationId);

    expect(count($calls))->toBe(2);
    expect($calls[0]['tool_name'])->toBe('First');
    expect($calls[1]['tool_name'])->toBe('Second');
});

// --- Metrics ---

it('getMetricsSummary returns correct totals', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($id, invocationData());
    $driver->recordInvocationCompleted($id, [
        'status' => 'completed',
        'prompt_tokens' => 100,
        'completion_tokens' => 50,
        'estimated_cost_usd' => 0.001050,
        'duration_ms' => 200,
        'steps_count' => 1,
    ]);

    $summary = $driver->getMetricsSummary('24h');

    expect($summary['total_invocations'])->toBe(1);
    expect($summary['total_cost_usd'])->toBeGreaterThan(0.0);
    expect($summary['total_tokens'])->toBe(150);
});

it('getChartData returns an array with date-value pairs', function () {
    $id = (string) Str::uuid();
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted($id, invocationData());
    $driver->recordInvocationCompleted($id, [
        'status' => 'completed',
        'estimated_cost_usd' => 0.001,
        'steps_count' => 1,
    ]);

    $data = $driver->getChartData('cost', 7);

    expect($data)->toBeArray();
    expect(count($data))->toBeGreaterThan(0);
    expect($data[0])->toHaveKeys(['date', 'value']);
});

// --- Maintenance ---

it('totalCount returns the number of invocations', function () {
    $driver = app(StorageDriver::class);

    expect($driver->totalCount())->toBe(0);

    $driver->recordInvocationStarted((string) Str::uuid(), invocationData());
    $driver->recordInvocationStarted((string) Str::uuid(), invocationData());

    expect($driver->totalCount())->toBe(2);
});

it('oldestRecord returns null when no records exist', function () {
    expect(app(StorageDriver::class)->oldestRecord())->toBeNull();
});

it('oldestRecord returns a DateTimeInterface', function () {
    $driver = app(StorageDriver::class);
    $driver->recordInvocationStarted((string) Str::uuid(), invocationData());

    expect($driver->oldestRecord())->toBeInstanceOf(DateTimeInterface::class);
});

it('prune deletes records older than the given days', function () {
    $driver = app(StorageDriver::class);
    $oldId = (string) Str::uuid();
    $newId = (string) Str::uuid();

    $driver->recordInvocationStarted($oldId, invocationData());
    $driver->recordInvocationStarted($newId, invocationData());

    // Back-date the old record
    DB::table('ai_ledger_invocations')
        ->where('invocation_id', $oldId)
        ->update(['created_at' => now()->subDays(60)]);

    $deleted = $driver->prune(30);

    expect($deleted)->toBe(1);
    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $oldId)->exists())->toBeFalse();
    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $newId)->exists())->toBeTrue();
});

it('clear removes all records from all tables', function () {
    $driver = app(StorageDriver::class);
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();
    $driver->recordInvocationStarted($invocationId, invocationData());
    $driver->recordToolCallStarted($invocationId, $toolId, toolCallData($invocationId));
    $driver->recordFailover(['from_provider' => 'anthropic', 'from_model' => 'claude-sonnet-4', 'exception_class' => 'RuntimeException', 'exception_message' => 'fail']);

    $driver->clear();

    expect(DB::table('ai_ledger_invocations')->count())->toBe(0);
    expect(DB::table('ai_ledger_tool_calls')->count())->toBe(0);
    expect(DB::table('ai_ledger_failovers')->count())->toBe(0);
});
