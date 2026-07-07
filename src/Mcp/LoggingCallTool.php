<?php

namespace WCFLabs\AiLedger\Mcp;

use Generator;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Methods\CallTool;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Transport\JsonRpcRequest;
use Laravel\Mcp\Server\Transport\JsonRpcResponse;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Events\FilteringToolCall;
use WCFLabs\AiLedger\Listeners\RecordPromptingAgent;

final class LoggingCallTool extends CallTool
{
    public function handle(JsonRpcRequest $request, ServerContext $context): Generator|JsonRpcResponse
    {
        $toolName = $request->params['name'] ?? null;
        $tool = $toolName
            ? $context->tools()->first(fn ($t): bool => $t->name() === $toolName)
            : null;

        if ($tool === null || AiLedger::isLoggingDisabled()) {
            return parent::handle($request, $context);
        }

        $toolInvocationId = (string) Str::uuid();
        $invocationId = RecordPromptingAgent::$currentInvocationId;

        $data = [
            'invocation_id' => $invocationId,
            'tool_type' => 'mcp_server',
            'tool_class' => get_class($tool),
            'tool_name' => $tool->name(),
            'arguments' => config('ai-ledger.recording.tool_arguments', true)
                ? ($request->params['arguments'] ?? null)
                : null,
            'status' => 'started',
            'context' => null,
        ];

        if (app('events')->until(new FilteringToolCall($invocationId, $toolInvocationId, $data)) === false) {
            return parent::handle($request, $context);
        }

        $start = hrtime(true);
        $driver = app(StorageDriver::class);
        $driver->recordToolCallStarted($invocationId ?? '', $toolInvocationId, $data);

        try {
            $result = parent::handle($request, $context);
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
}
