<?php

namespace WCFLabs\AiLedger\Tests\Fakes;

use Laravel\Ai\Contracts\Gateway\TextGateway;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\StreamableAgentResponse;

class FakeTextProvider implements TextProvider
{
    public function name(): string
    {
        return 'anthropic';
    }

    public function prompt(AgentPrompt $prompt): AgentResponse
    {
        throw new \BadMethodCallException('Not implemented in FakeTextProvider');
    }

    public function stream(AgentPrompt $prompt): StreamableAgentResponse
    {
        throw new \BadMethodCallException('Not implemented in FakeTextProvider');
    }

    public function textGateway(): TextGateway
    {
        throw new \BadMethodCallException('Not implemented in FakeTextProvider');
    }

    public function useTextGateway(TextGateway $gateway): static
    {
        throw new \BadMethodCallException('Not implemented in FakeTextProvider');
    }

    public function defaultTextModel(): string
    {
        return 'claude-sonnet-4';
    }

    public function cheapestTextModel(): string
    {
        return 'claude-sonnet-4';
    }

    public function smartestTextModel(): string
    {
        return 'claude-sonnet-4';
    }
}
