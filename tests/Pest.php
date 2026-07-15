<?php

use Illuminate\Support\Str;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\ToolInvoked;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use WCFLabs\AiLedger\Tests\Fakes\FakeAgent;
use WCFLabs\AiLedger\Tests\Fakes\FakeTextProvider;
use WCFLabs\AiLedger\Tests\Fakes\FakeTool;
use WCFLabs\AiLedger\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

function makePromptingEvent(?string $id = null, ?object $agent = null, array $attachments = []): PromptingAgent
{
    $invocationId = $id ?? (string) Str::uuid();
    $prompt = new AgentPrompt(
        $agent ?? new FakeAgent,
        'Test prompt',
        $attachments,
        new FakeTextProvider,
        'claude-sonnet-4-6',
    );

    return new PromptingAgent($invocationId, $prompt);
}

function makeAgentPromptedEvent(string $invocationId, int $promptTokens = 100, int $completionTokens = 50, ?object $agent = null): AgentPrompted
{
    $prompt = new AgentPrompt(
        $agent ?? new FakeAgent,
        'Test prompt',
        [],
        new FakeTextProvider,
        'claude-sonnet-4-6',
    );
    $response = new AgentResponse(
        $invocationId,
        'Test response',
        new Usage(promptTokens: $promptTokens, completionTokens: $completionTokens),
        new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    return new AgentPrompted($invocationId, $prompt, $response);
}

function makeInvokingToolEvent(string $invocationId, ?string $toolInvocationId = null, array $arguments = ['param' => 'value']): InvokingTool
{
    return new InvokingTool(
        $invocationId,
        $toolInvocationId ?? (string) Str::uuid(),
        new FakeAgent,
        new FakeTool,
        $arguments,
    );
}

function makeToolInvokedEvent(string $invocationId, string $toolInvocationId, mixed $result = 'tool result'): ToolInvoked
{
    return new ToolInvoked(
        $invocationId,
        $toolInvocationId,
        new FakeAgent,
        new FakeTool,
        ['param' => 'value'],
        $result,
    );
}
