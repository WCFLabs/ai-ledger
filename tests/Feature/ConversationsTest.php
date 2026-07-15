<?php

use Illuminate\Support\Str;
use WCFLabs\AiLedger\Contracts\StorageDriver;

function conversationInvocation(string $conversationId, array $overrides = []): array
{
    return array_merge([
        'agent_class' => 'App\Ai\TestAgent',
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4',
        'prompt' => 'Hello',
        'is_streaming' => 0,
        'conversation_id' => $conversationId,
        'prompt_tokens' => 100,
        'completion_tokens' => 50,
        'estimated_cost_usd' => 0.001,
        'status' => 'completed',
    ], $overrides);
}

it('groups invocations into conversations with aggregates', function () {
    $driver = app(StorageDriver::class);
    $conversationId = (string) Str::uuid();

    $driver->recordInvocationStarted((string) Str::uuid(), conversationInvocation($conversationId, [
        'attachments' => [['type' => 'base64-image', 'category' => 'image', 'name' => 'a.png']],
    ]));
    $driver->recordInvocationStarted((string) Str::uuid(), conversationInvocation($conversationId, [
        'attachments' => [
            ['type' => 'stored-document', 'category' => 'document', 'name' => 'b.pdf'],
            ['type' => 'remote-image', 'category' => 'image', 'name' => 'c.jpg'],
        ],
    ]));
    // A separate invocation not belonging to any conversation.
    $driver->recordInvocationStarted((string) Str::uuid(), conversationInvocation($conversationId, ['conversation_id' => null]));

    $result = $driver->getConversations();

    expect($result['total'])->toBe(1);
    expect($result['data'])->toHaveCount(1);

    $conversation = $result['data'][0];
    expect($conversation['conversation_id'])->toBe($conversationId);
    expect((int) $conversation['turns'])->toBe(2);
    expect((int) $conversation['total_tokens'])->toBe(300);
    expect((int) $conversation['attachments_count'])->toBe(3);
    expect(round((float) $conversation['total_cost_usd'], 3))->toBe(0.002);
});

it('returns the invocations of a conversation ordered by creation time', function () {
    $driver = app(StorageDriver::class);
    $conversationId = (string) Str::uuid();

    $driver->recordInvocationStarted((string) Str::uuid(), conversationInvocation($conversationId, ['prompt' => 'first']));
    $driver->recordInvocationStarted((string) Str::uuid(), conversationInvocation($conversationId, ['prompt' => 'second']));

    $invocations = $driver->getInvocationsForConversation($conversationId);

    expect($invocations)->toHaveCount(2);
    expect($invocations[0]['conversation_id'])->toBe($conversationId);
});
