<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;
use WCFLabs\AiLedger\Tests\Fakes\ConversationalFakeAgent;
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

it('does not capture system prompt or messages by default', function () {
    $id = (string) Str::uuid();

    event(makePromptingEvent($id, new ConversationalFakeAgent));

    $record = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->first();
    expect($record->system_prompt)->toBeNull();
    expect($record->messages)->toBeNull();
});

it('captures the system instructions when recording.instructions is enabled', function () {
    config()->set('ai-ledger.recording.instructions', true);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id, new ConversationalFakeAgent));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('system_prompt'))
        ->toBe('You are a helpful assistant.');
});

it('caps the captured instructions at max_instructions_length', function () {
    config()->set('ai-ledger.recording.instructions', true);
    config()->set('ai-ledger.recording.max_instructions_length', 10);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id, new ConversationalFakeAgent));

    $stored = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('system_prompt');
    expect($stored)->toStartWith('You are a ');
    expect($stored)->toContain('truncated');
});

it('serializes the conversation history when recording.messages is enabled', function () {
    config()->set('ai-ledger.recording.messages', true);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id, new ConversationalFakeAgent));

    $messages = json_decode(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('messages'), true);

    expect($messages)->toBe([
        ['role' => 'user', 'content' => 'Hello there', 'attachments' => 1],
        ['role' => 'assistant', 'content' => 'Hi, how can I help?'],
    ]);
});

it('omits binary attachment payloads and keeps only metadata markers', function () {
    config()->set('ai-ledger.recording.messages', true);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id, new ConversationalFakeAgent));

    $raw = DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('messages');

    expect($raw)->not->toContain('binary-attachment-payload');
});

it('does not capture messages for a non-conversational agent', function () {
    config()->set('ai-ledger.recording.messages', true);

    $id = (string) Str::uuid();
    event(makePromptingEvent($id, new FakeAgent));

    expect(DB::table('ai_ledger_invocations')->where('invocation_id', $id)->value('messages'))->toBeNull();
});
