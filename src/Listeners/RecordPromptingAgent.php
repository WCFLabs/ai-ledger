<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StreamingAgent;
use ReflectionClass;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Attributes\Tag;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringInvocation;
use WCFLabs\AiLedger\Support\AttachmentSummarizer;

final class RecordPromptingAgent
{
    public static ?string $currentInvocationId = null;

    /** @var array<string, int> invocationId => hrtime nanoseconds */
    private static array $startTimes = [];

    /** @var array<string, string> agentClass => invocationId (for failover correlation) */
    public static array $activeInvocationsByAgent = [];

    public function handle(PromptingAgent $event): void
    {
        if (AiLedger::isLoggingDisabled()) {
            return;
        }

        $tags = $this->resolveTagsFromAgent($event->prompt->agent);
        $pendingTags = AiLedger::flushPendingTags();
        $allTags = array_values(array_unique(array_merge($tags, $pendingTags)));

        $providerInstance = $event->prompt->provider;
        $data = [
            'agent_class' => get_class($event->prompt->agent),
            'provider' => method_exists($providerInstance, 'name')
                ? $providerInstance->name()
                : class_basename($providerInstance),
            'model' => $event->prompt->model,
            'prompt' => config('ai-ledger.recording.prompt_text', true)
                ? $event->prompt->prompt
                : null,
            'is_streaming' => $event instanceof StreamingAgent ? 1 : 0,
            'tags' => $allTags ?: null,
            'attachments' => config('ai-ledger.recording.attachments', true)
                ? (AttachmentSummarizer::summarize($event->prompt->attachments) ?: null)
                : null,
            'user_id' => auth()->id(),
            'status' => 'started',
        ];

        if (app('events')->until(new FilteringInvocation($event->invocationId, $data)) === false) {
            return;
        }

        self::$startTimes[$event->invocationId] = hrtime(true);
        self::$currentInvocationId = $event->invocationId;
        self::$activeInvocationsByAgent[get_class($event->prompt->agent)] = $event->invocationId;

        app(StorageDriver::class)->recordInvocationStarted($event->invocationId, $data);
    }

    /** @return string[] */
    private function resolveTagsFromAgent(object $agent): array
    {
        $reflection = new ReflectionClass($agent);
        $tags = [];

        foreach ($reflection->getAttributes(Tag::class) as $attribute) {
            $instance = $attribute->newInstance();
            $tags = array_merge($tags, $instance->names);
        }

        return $tags;
    }

    public static function durationMs(string $invocationId): ?int
    {
        if (! isset(self::$startTimes[$invocationId])) {
            return null;
        }

        return (int) ((hrtime(true) - self::$startTimes[$invocationId]) / 1_000_000);
    }

    public static function cleanup(string $invocationId, string $agentClass): void
    {
        unset(self::$startTimes[$invocationId]);
        unset(self::$activeInvocationsByAgent[$agentClass]);

        if (self::$currentInvocationId === $invocationId) {
            self::$currentInvocationId = null;
        }
    }
}
