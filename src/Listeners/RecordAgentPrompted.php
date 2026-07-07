<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Events\AgentPrompted;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Cost\CostCalculator;

final class RecordAgentPrompted
{
    public function handle(AgentPrompted $event): void
    {
        if (AiLedger::isLoggingDisabled()) {
            return;
        }

        $response = $event->response;
        $agentClass = get_class($event->prompt->agent);
        $durationMs = RecordPromptingAgent::durationMs($event->invocationId);

        $providerInstance = $event->prompt->provider;
        $provider = $response->meta->provider ?? (
            method_exists($providerInstance, 'name')
                ? $providerInstance->name()
                : class_basename($providerInstance)
        );
        $model = $response->meta->model ?? $event->prompt->model;

        $usage = $response->usage;
        $cost = CostCalculator::calculate($provider, $model, $usage);

        $lastStep = $response->steps->last();

        $data = [
            'provider' => $provider,
            'model' => $model,
            'response_text' => config('ai-ledger.recording.response_text', true)
                ? $response->text
                : null,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'cache_write_input_tokens' => $usage->cacheWriteInputTokens,
            'cache_read_input_tokens' => $usage->cacheReadInputTokens,
            'reasoning_tokens' => $usage->reasoningTokens,
            'estimated_cost_usd' => $cost,
            'duration_ms' => $durationMs,
            'finish_reason' => $lastStep?->finishReason?->value,
            'steps_count' => $response->steps->count(),
            'conversation_id' => $response->conversationId,
            'citations' => $response->meta->citations->isNotEmpty()
                ? $response->meta->citations->toArray()
                : null,
            'status' => 'completed',
        ];

        app(StorageDriver::class)->recordInvocationCompleted($event->invocationId, $data);

        RecordPromptingAgent::cleanup($event->invocationId, $agentClass);
    }
}
