<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Tools\ToolNameResolver;
use ReflectionClass;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Attributes\Tag;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringToolCall;

final class RecordInvokingTool
{
    /** @var array<string, int> toolInvocationId => hrtime nanoseconds */
    private static array $startTimes = [];

    public function handle(InvokingTool $event): void
    {
        if (AiLedger::isLoggingDisabled()) {
            return;
        }

        $toolName = ToolNameResolver::resolve($event->tool);
        $toolClass = get_class($event->tool);
        $tags = $this->resolveTagsFromTool($event->tool);
        $toolType = $this->resolveToolType($event->tool);

        $data = [
            'invocation_id' => $event->invocationId,
            'tool_type' => $toolType,
            'agent_class' => get_class($event->agent),
            'tool_class' => $toolClass,
            'tool_name' => $toolName,
            'arguments' => config('ai-ledger.recording.tool_arguments', true)
                ? $event->arguments
                : null,
            'tags' => $tags ?: null,
            'status' => 'started',
        ];

        if (app('events')->until(new FilteringToolCall($event->invocationId, $event->toolInvocationId, $data)) === false) {
            return;
        }

        self::$startTimes[$event->toolInvocationId] = hrtime(true);

        app(StorageDriver::class)->recordToolCallStarted(
            $event->invocationId,
            $event->toolInvocationId,
            $data
        );
    }

    private function resolveToolType(object $tool): string
    {
        return match (true) {
            is_a($tool, 'Laravel\\Ai\\Tools\\McpServerTool') => 'mcp_server',
            is_a($tool, 'Laravel\\Ai\\Tools\\McpTool') => 'mcp_client',
            default => 'agent',
        };
    }

    /** @return string[] */
    private function resolveTagsFromTool(object $tool): array
    {
        $reflection = new ReflectionClass($tool);
        $tags = [];

        foreach ($reflection->getAttributes(Tag::class) as $attribute) {
            $instance = $attribute->newInstance();
            $tags = array_merge($tags, $instance->names);
        }

        return $tags;
    }

    public static function durationMs(string $toolInvocationId): ?int
    {
        if (! isset(self::$startTimes[$toolInvocationId])) {
            return null;
        }

        return (int) ((hrtime(true) - self::$startTimes[$toolInvocationId]) / 1_000_000);
    }

    public static function cleanup(string $toolInvocationId): void
    {
        unset(self::$startTimes[$toolInvocationId]);
    }
}
