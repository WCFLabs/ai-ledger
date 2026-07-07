<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Events\FilteringInvocation;
use WCFLabs\AiLedger\Events\FilteringToolCall;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;

afterEach(function () {
    RecordPromptingAgent::$currentInvocationId = null;
    RecordPromptingAgent::$activeInvocationsByAgent = [];
});

it('does not record when AiLedger::withoutLogging() wraps the event dispatch', function () {
    $id = (string) Str::uuid();

    AiLedger::withoutLogging(fn () => event(makePromptingEvent($id)));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->exists())->toBeFalse();
});

it('does not record an invocation when FilteringInvocation listener returns false', function () {
    $id = (string) Str::uuid();

    Event::listen(FilteringInvocation::class, fn () => false);
    event(makePromptingEvent($id));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->exists())->toBeFalse();
});

it('records the invocation when FilteringInvocation listener returns true', function () {
    $id = (string) Str::uuid();

    Event::listen(FilteringInvocation::class, fn () => true);
    event(makePromptingEvent($id));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->exists())->toBeTrue();
});

it('does not record a tool call when FilteringToolCall listener returns false', function () {
    $invocationId = (string) Str::uuid();
    $toolId = (string) Str::uuid();

    event(makePromptingEvent($invocationId));

    Event::listen(FilteringToolCall::class, fn () => false);
    event(makeInvokingToolEvent($invocationId, $toolId));

    expect(DB::table('ai_ledger_tool_calls')->where('tool_invocation_id', $toolId)->exists())->toBeFalse();
});
