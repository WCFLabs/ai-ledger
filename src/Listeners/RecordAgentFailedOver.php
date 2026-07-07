<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Events\AgentFailedOver;
use Laravel\Ai\Events\ProviderFailedOver;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class RecordAgentFailedOver
{
    public function handle(ProviderFailedOver $event): void
    {
        if (AiLedger::isLoggingDisabled()) {
            return;
        }

        $agentClass = null;
        $invocationId = null;

        if ($event instanceof AgentFailedOver) {
            $agentClass = get_class($event->agent);
            $invocationId = RecordPromptingAgent::$activeInvocationsByAgent[$agentClass] ?? null;
        }

        app(StorageDriver::class)->recordFailover([
            'invocation_id' => $invocationId,
            'agent_class' => $agentClass,
            'from_provider' => $event->provider->name(),
            'from_model' => $event->model,
            'exception_class' => get_class($event->exception),
            'exception_message' => $event->exception instanceof \Throwable ? $event->exception->getMessage() : '',
        ]);
    }
}
