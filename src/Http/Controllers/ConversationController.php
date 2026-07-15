<?php

namespace WCFLabs\AiLedger\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class ConversationController extends Controller
{
    public function __construct(private readonly StorageDriver $driver) {}

    public function index(Request $request)
    {
        $filters = $request->only(['user_id', 'date_from', 'date_to']);
        $page = (int) $request->get('page', 1);
        $result = $this->driver->getConversations($filters, 25, $page);

        return view('ai-ledger::conversations.index', compact('result', 'filters'));
    }

    public function show(string $conversationId)
    {
        $invocations = $this->driver->getInvocationsForConversation($conversationId);

        abort_if($invocations === [], 404);

        $summary = $this->summarize($conversationId, $invocations);

        return view('ai-ledger::conversations.show', compact('conversationId', 'invocations', 'summary'));
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $filters = $request->only(['user_id', 'date_from', 'date_to']);
        $page = (int) $request->get('page', 1);

        return response()->json($this->driver->getConversations($filters, 25, $page));
    }

    public function apiShow(string $conversationId): JsonResponse
    {
        $invocations = $this->driver->getInvocationsForConversation($conversationId);

        abort_if($invocations === [], 404);

        $summary = $this->summarize($conversationId, $invocations);

        return response()->json(compact('conversationId', 'invocations', 'summary'));
    }

    /**
     * Aggregate per-turn invocations into a conversation-level summary.
     *
     * @param  array<int, array<string, mixed>>  $invocations
     * @return array<string, mixed>
     */
    private function summarize(string $conversationId, array $invocations): array
    {
        $totalTokens = 0;
        $totalCost = 0.0;
        $totalAttachments = 0;

        foreach ($invocations as $invocation) {
            $totalTokens += ($invocation['prompt_tokens'] ?? 0) + ($invocation['completion_tokens'] ?? 0);
            $totalCost += (float) ($invocation['estimated_cost_usd'] ?? 0);
            $totalAttachments += count($this->decodeAttachments($invocation['attachments'] ?? null));
        }

        return [
            'conversation_id' => $conversationId,
            'turns' => count($invocations),
            'total_tokens' => $totalTokens,
            'total_cost_usd' => $totalCost,
            'attachments_count' => $totalAttachments,
            'started_at' => $invocations[0]['created_at'] ?? null,
            'last_activity' => $invocations[count($invocations) - 1]['created_at'] ?? null,
        ];
    }

    /**
     * Decode an attachments value that may be a JSON string (database driver) or array (file driver).
     *
     * @return array<int, array<string, mixed>>
     */
    private function decodeAttachments(mixed $attachments): array
    {
        if (is_array($attachments)) {
            return $attachments;
        }

        if (is_string($attachments)) {
            $decoded = json_decode($attachments, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
