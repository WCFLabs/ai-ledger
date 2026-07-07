<?php

use Illuminate\Support\Facades\DB;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Events\FilteringToolCall;
use WCFLabs\AiLedger\Tests\Fakes\FakeMcpServer;
use WCFLabs\AiLedger\Tests\Fakes\FakeMcpServerToolInner;

it('automatically logs an mcp server tool call without any manual setup', function () {
    FakeMcpServer::tool(new FakeMcpServerToolInner);

    $record = DB::table('ai_ledger_tool_calls')->first();

    expect($record)->not->toBeNull();
    expect($record->tool_type)->toBe('mcp_server');
    expect($record->tool_name)->toBe('fake_mcp_tool');
    expect($record->status)->toBe('completed');
    expect((int) $record->duration_ms)->toBeGreaterThanOrEqual(0);
});

it('stores tool arguments when recording.tool_arguments is enabled', function () {
    FakeMcpServer::tool(new FakeMcpServerToolInner, ['key' => 'value']);

    $record = DB::table('ai_ledger_tool_calls')->first();

    expect(json_decode($record->arguments, true))->toBe(['key' => 'value']);
});

it('omits tool arguments when recording.tool_arguments is disabled', function () {
    config()->set('ai-ledger.recording.tool_arguments', false);

    FakeMcpServer::tool(new FakeMcpServerToolInner, ['key' => 'value']);

    $record = DB::table('ai_ledger_tool_calls')->first();

    expect($record->arguments)->toBeNull();
});

it('skips logging when ai-log is disabled', function () {
    AiLedger::withoutLogging(function () {
        FakeMcpServer::tool(new FakeMcpServerToolInner);
    });

    expect(DB::table('ai_ledger_tool_calls')->count())->toBe(0);
});

it('skips logging when the FilteringToolCall listener returns false', function () {
    Event::listen(FilteringToolCall::class, fn () => false);

    FakeMcpServer::tool(new FakeMcpServerToolInner);

    expect(DB::table('ai_ledger_tool_calls')->count())->toBe(0);
});

it('stores the tool class of the concrete mcp server tool', function () {
    FakeMcpServer::tool(new FakeMcpServerToolInner);

    $record = DB::table('ai_ledger_tool_calls')->first();

    expect($record->tool_class)->toBe(FakeMcpServerToolInner::class);
});
