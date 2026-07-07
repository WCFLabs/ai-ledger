<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use WCFLabs\AiLedger\Contracts\StorageDriver;

function seedInvocation(array $overrides = []): string
{
    $id = (string) Str::uuid();
    DB::table('ai_ledger_invocations')->insert(array_merge([
        'invocation_id' => $id,
        'agent_class' => 'App\Ai\TestAgent',
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4',
        'status' => 'completed',
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));

    return $id;
}

it('prunes records older than the configured days', function () {
    $oldId = seedInvocation(['created_at' => now()->subDays(60), 'updated_at' => now()->subDays(60)]);
    $newId = seedInvocation();

    $this->artisan('ai-ledger:prune', ['--days' => 30])
        ->assertExitCode(0);

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $oldId)->exists())->toBeFalse();
    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $newId)->exists())->toBeTrue();
});

it('respects the --days option over the config value', function () {
    $oldId = seedInvocation(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)]);

    $this->artisan('ai-ledger:prune', ['--days' => 5])
        ->assertExitCode(0);

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $oldId)->exists())->toBeFalse();
});

it('clears all records when ai-ledger:clear --force is run', function () {
    $invocationId = seedInvocation();
    DB::table('ai_ledger_tool_calls')->insert([
        'tool_invocation_id' => (string) Str::uuid(),
        'invocation_id' => $invocationId,
        'tool_type' => 'agent',
        'tool_class' => 'App\Ai\Tools\TestTool',
        'tool_name' => 'TestTool',
        'status' => 'completed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('ai-ledger:clear', ['--force' => true])
        ->assertExitCode(0);

    expect(app(StorageDriver::class)->totalCount())->toBe(0);
    expect(DB::table('ai_ledger_tool_calls')->count())->toBe(0);
});
