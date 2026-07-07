<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;
use WCFLabs\AiLedger\Tests\Fakes\FakeAgent;
use WCFLabs\AiLedger\Tests\Fakes\TaggedFakeAgent;

afterEach(function () {
    RecordPromptingAgent::$currentInvocationId = null;
    RecordPromptingAgent::$activeInvocationsByAgent = [];
});

it('creates a started invocation record when PromptingAgent fires', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id));

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    expect($record)->not->toBeNull();
    expect($record->status)->toBe('started');
    expect($record->agent_class)->toBe(FakeAgent::class);
    expect($record->provider)->toBe('anthropic');
    expect($record->model)->toBe('claude-sonnet-4-6');
});

it('updates the invocation to completed when AgentPrompted fires', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id));
    event(makeAgentPromptedEvent($id, promptTokens: 100, completionTokens: 50));

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    expect($record->status)->toBe('completed');
    expect((int) $record->prompt_tokens)->toBe(100);
    expect((int) $record->completion_tokens)->toBe(50);
    expect($record->response_text)->toBe('Test response');
    expect($record->estimated_cost_usd)->not->toBeNull();
    expect((int) $record->duration_ms)->toBeGreaterThanOrEqual(0);
});

it('clears currentInvocationId after the invocation completes', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id));
    expect(RecordPromptingAgent::$currentInvocationId)->toBe($id);

    event(makeAgentPromptedEvent($id));
    expect(RecordPromptingAgent::$currentInvocationId)->toBeNull();
});

it('does not store prompt text when recording.prompt_text is false', function () {
    config()->set('ai-ledger.recording.prompt_text', false);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('prompt'))->toBeNull();
});

it('does not store response text when recording.response_text is false', function () {
    config()->set('ai-ledger.recording.response_text', false);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id));
    event(makeAgentPromptedEvent($id));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('response_text'))->toBeNull();
});

it('attaches programmatic tags from AiLedger::tag()', function () {
    AiLedger::tag('my-tag', 'other-tag');

    $id = (string) Str::uuid();
    event(makePromptingEvent($id));

    $tags = json_decode(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('tags'), true);
    expect($tags)->toBe(['my-tag', 'other-tag']);
});

it('attaches attribute tags from #[Tag] on the agent class', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id, new TaggedFakeAgent));

    $tags = json_decode(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('tags'), true);
    expect($tags)->toContain('tagged');
});
