<?php

namespace WCFLabs\AiLedger\Listeners;

use Laravel\Ai\Events\ToolInvoked;
use Stringable;
use WCFLabs\AiLedger\AiLedger;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class RecordToolInvoked
{
    public function handle(ToolInvoked $event): void
    {
        if (AiLedger::isLoggingDisabled()) {
            return;
        }

        $durationMs = RecordInvokingTool::durationMs($event->toolInvocationId);
        $result = $this->serializeResult($event->result);

        $data = [
            'result' => config('ai-ledger.recording.tool_results', true) ? $result : null,
            'duration_ms' => $durationMs,
            'status' => 'completed',
        ];

        app(StorageDriver::class)->recordToolCallCompleted(
            $event->invocationId,
            $event->toolInvocationId,
            $data
        );

        RecordInvokingTool::cleanup($event->toolInvocationId);
    }

    private function serializeResult(mixed $result): ?string
    {
        if ($result === null) {
            return null;
        }

        $serialized = match (true) {
            is_string($result) => $result,
            $result instanceof Stringable => (string) $result,
            is_array($result) || is_object($result) => json_encode($result, JSON_UNESCAPED_UNICODE),
            default => (string) $result,
        };

        $maxLength = config('ai-ledger.recording.max_tool_result_length', 5000);

        if ($maxLength !== null && mb_strlen($serialized) > $maxLength) {
            $total = mb_strlen($serialized);
            $serialized = mb_substr($serialized, 0, $maxLength)."…[truncated, {$total} chars total]";
        }

        return $serialized;
    }
}
