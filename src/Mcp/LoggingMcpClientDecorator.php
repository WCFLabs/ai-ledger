<?php

namespace WCFLabs\AiLedger\Mcp;

use Illuminate\Support\Str;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringToolCall;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;

/**
 * Wraps a laravel/mcp Client to log outbound tool calls.
 * Use via: $client = new LoggingMcpClientDecorator($client);
 */
final class LoggingMcpClientDecorator
{
    public function __construct(private readonly object $inner) {}

    public function callTool(string $name, array $arguments = []): mixed
    {
        if (AiLedger::isLoggingDisabled()) {
            return $this->inner->callTool($name, $arguments);
        }

        $toolInvocationId = (string) Str::uuid();
        $invocationId = RecordPromptingAgent::$currentInvocationId;

        $data = [
            'invocation_id' => $invocationId,
            'tool_type' => 'mcp_client',
            'tool_class' => 'mcp_client_tool',
            'tool_name' => $name,
            'arguments' => config('ai-ledger.recording.tool_arguments', true) ? $arguments : null,
            'status' => 'started',
            'context' => null,
        ];

        if (app('events')->until(new FilteringToolCall($invocationId, $toolInvocationId, $data)) === false) {
            return $this->inner->callTool($name, $arguments);
        }

        $start = hrtime(true);
        $driver = app(StorageDriver::class);
        $driver->recordToolCallStarted($invocationId ?? '', $toolInvocationId, $data);

        try {
            $result = $this->inner->callTool($name, $arguments);
            $durationMs = (int) ((hrtime(true) - $start) / 1_000_000);
            $driver->recordToolCallCompleted($invocationId ?? '', $toolInvocationId, [
                'status' => 'completed',
                'duration_ms' => $durationMs,
                'result' => json_encode($result),
            ]);

            return $result;
        } catch (\Throwable $e) {
            $driver->recordToolCallFailed($invocationId ?? '', $toolInvocationId, $e->getMessage());
            throw $e;
        }
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->inner->$name(...$arguments);
    }
}
