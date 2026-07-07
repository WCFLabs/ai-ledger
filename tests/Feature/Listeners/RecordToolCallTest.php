<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Tools\McpServerTool;
use Laravel\Ai\Tools\McpTool;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;
use WCFLabs\AiLedger\Tests\Fakes\FakeAgent;
use WCFLabs\AiLedger\Tests\Fakes\FakeMcpServerToolInner;

afterEach(function () {
    RecordPromptingAgent::$currentInvocationId = null;
    RecordPromptingAgent::$activeInvocationsByAgent = [];
});

it('creates a started tool call record when InvokingTool fires', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    event(makePromptingEvent($invocationId));
    event(makeInvokingToolEvent($invocationId, $toolId));

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record)->not->toBeNull();
    expect($record->status)->toBe('started');
    expect($record->tool_type)->toBe('agent');
    expect($record->invocation_id)->toBe($invocationId);
});

it('updates the tool call to completed when ToolInvoked fires', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    event(makePromptingEvent($invocationId));
    event(makeInvokingToolEvent($invocationId, $toolId));
    event(makeToolInvokedEvent($invocationId, $toolId, 'the result'));

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record->status)->toBe('completed');
    expect($record->result)->toBe('the result');
    expect((int) $record->duration_ms)->toBeGreaterThanOrEqual(0);
});

it('does not store tool result when recording.tool_results is false', function () {
    config()->set('ai-ledger.recording.tool_results', false);

    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    event(makePromptingEvent($invocationId));
    event(makeInvokingToolEvent($invocationId, $toolId));
    event(makeToolInvokedEvent($invocationId, $toolId, 'some result'));

    expect(DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->value('result'))->toBeNull();
});

it('truncates tool results exceeding max_tool_result_length', function () {
    config()->set('ai-ledger.recording.max_tool_result_length', 10);

    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();
    $longResult = str_repeat('x', 100);

    event(makePromptingEvent($invocationId));
    event(makeInvokingToolEvent($invocationId, $toolId));
    event(makeToolInvokedEvent($invocationId, $toolId, $longResult));

    $stored = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->value('result');
    expect(mb_strlen($stored))->toBeLessThan(mb_strlen($longResult));
    expect($stored)->toContain('truncated');
});

it('sets tool_type to mcp_server when the agent tool is a McpServerTool wrapper', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    $wrappedTool = new McpServerTool(new FakeMcpServerToolInner);

    event(makePromptingEvent($invocationId));
    event(new InvokingTool($invocationId, $toolId, new FakeAgent, $wrappedTool, []));

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record->tool_type)->toBe('mcp_server');
    expect($record->tool_name)->toBe('fake_mcp_tool');
});

it('sets tool_type to mcp_client when the agent tool is a McpTool wrapper', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    $fakePrimitive = (object) ['name' => 'search', 'description' => 'Search tool', 'inputSchema' => []];
    $wrappedTool = new McpTool($fakePrimitive);

    event(makePromptingEvent($invocationId));
    event(new InvokingTool($invocationId, $toolId, new FakeAgent, $wrappedTool, []));

    $record = DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->first();
    expect($record->tool_type)->toBe('mcp_client');
    expect($record->tool_name)->toBe('mcp_tools_search');
});
