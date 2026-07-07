<?php

namespace WCFLabs\AiLedger\Mcp;

use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Tool;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringToolCall;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;

/**
 * Wraps a laravel/mcp Server Tool to log inbound MCP tool calls.
 *
 * Usage in the host application's MCP server configuration:
 *   $server->register(LoggingMcpServerToolDecorator::wrap(new MyTool()));
 */
final class LoggingMcpServerToolDecorator
{
    private function __construct() {}

    /**
     * Wraps any laravel/mcp Server\Tool with logging.
     * Returns a new anonymous subclass that intercepts handle().
     */
    public static function wrap(Tool $tool): Tool
    {
        return new class($tool) extends Tool
        {
            public function __construct(private readonly Tool $inner)
            {
                // Do not call parent — Tool has no constructor
            }

            public function name(): string
            {
                return $this->inner->name();
            }

            public function description(): string
            {
                return $this->inner->description();
            }

            public function handle(): mixed
            {
                if (AiLedger::isLoggingDisabled()) {
                    return Container::getInstance()->call([$this->inner, 'handle']);
                }

                $toolInvocationId = (string) Str::uuid();
                $invocationId = RecordPromptingAgent::$currentInvocationId;

                $data = [
                    'invocation_id' => $invocationId,
                    'tool_type' => 'mcp_server',
                    'tool_class' => get_class($this->inner),
                    'tool_name' => $this->inner->name(),
                    'arguments' => null,
                    'status' => 'started',
                    'context' => null,
                ];

                if (app('events')->until(new FilteringToolCall($invocationId, $toolInvocationId, $data)) === false) {
                    return Container::getInstance()->call([$this->inner, 'handle']);
                }

                $start = hrtime(true);
                $driver = app(StorageDriver::class);
                $driver->recordToolCallStarted($invocationId ?? '', $toolInvocationId, $data);

                try {
                    $result = Container::getInstance()->call([$this->inner, 'handle']);
                    $durationMs = (int) ((hrtime(true) - $start) / 1_000_000);
                    $driver->recordToolCallCompleted($invocationId ?? '', $toolInvocationId, [
                        'status' => 'completed',
                        'duration_ms' => $durationMs,
                    ]);

                    return $result;
                } catch (\Throwable $e) {
                    $driver->recordToolCallFailed($invocationId ?? '', $toolInvocationId, $e->getMessage());
                    throw $e;
                }
            }
        };
    }
}
