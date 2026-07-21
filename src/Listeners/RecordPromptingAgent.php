<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Events\PromptingAgent;
use Laravel\Ai\Events\StreamingAgent;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\MessageRole;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use ReflectionClass;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Attributes\Tag;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringInvocation;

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

        $agent = $event->prompt->agent;
        $providerInstance = $event->prompt->provider;
        $data = [
            'agent_class' => get_class($agent),
            'provider' => method_exists($providerInstance, 'name')
                ? $providerInstance->name()
                : class_basename($providerInstance),
            'model' => $event->prompt->model,
            'prompt' => config('ai-ledger.recording.prompt_text', true)
                ? $event->prompt->prompt
                : null,
            'system_prompt' => $this->resolveInstructions($agent),
            'messages' => $this->resolveMessages($agent),
            'is_streaming' => $event instanceof StreamingAgent ? 1 : 0,
            'tags' => $allTags ?: null,
            'user_id' => auth()->id(),
            'status' => 'started',
        ];

        if (app('events')->until(new FilteringInvocation($event->invocationId, $data)) === false) {
            return;
        }

        self::$startTimes[$event->invocationId] = hrtime(true);
        self::$currentInvocationId = $event->invocationId;
        self::$activeInvocationsByAgent[get_class($agent)] = $event->invocationId;

        app(StorageDriver::class)->recordInvocationStarted($event->invocationId, $data);
    }

    private function resolveInstructions(object $agent): ?string
    {
        if (! config('ai-ledger.recording.instructions', false)) {
            return null;
        }

        if (! method_exists($agent, 'instructions')) {
            return null;
        }

        $instructions = (string) $agent->instructions();

        $maxLength = config('ai-ledger.recording.max_instructions_length');

        if ($maxLength !== null && mb_strlen($instructions) > $maxLength) {
            $total = mb_strlen($instructions);
            $instructions = mb_substr($instructions, 0, $maxLength)."…[truncated, {$total} chars total]";
        }

        return $instructions;
    }

    /** @return array<int, array<string, mixed>>|null */
    private function resolveMessages(object $agent): ?array
    {
        if (! config('ai-ledger.recording.messages', false)) {
            return null;
        }

        if (! $agent instanceof Conversational) {
            return null;
        }

        return $this->serializeMessages($agent->messages());
    }

    /**
     * Serialize conversation messages to plain [{role, content}] entries.
     *
     * Binary and attachment payloads are dropped; only lightweight metadata
     * markers (attachment/tool-call/tool-result counts) are retained.
     *
     * @param  iterable<mixed>  $messages
     * @return array<int, array<string, mixed>>
     */
    private function serializeMessages(iterable $messages): array
    {
        $serialized = [];

        foreach ($messages as $message) {
            $role = $message->role ?? null;

            $entry = [
                'role' => $role instanceof MessageRole ? $role->value : (string) $role,
                'content' => $message->content ?? null,
            ];

            if ($message instanceof UserMessage && $message->attachments->isNotEmpty()) {
                $entry['attachments'] = $message->attachments->count();
            }

            if ($message instanceof AssistantMessage && $message->toolCalls->isNotEmpty()) {
                $entry['tool_calls'] = $message->toolCalls->count();
            }

            if ($message instanceof ToolResultMessage) {
                $entry['tool_results'] = $message->toolResults->count();
            }

            $serialized[] = $entry;
        }

        return $serialized;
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
