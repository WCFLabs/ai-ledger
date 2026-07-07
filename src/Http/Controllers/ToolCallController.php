<?php

namespace WCFLabs\AiLedger\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Drivers\DatabaseDriver;

final class ToolCallController extends Controller
{
    public function __construct(private readonly StorageDriver $driver) {}

    public function index(Request $request)
    {
        $filters = $request->only(['tool_name', 'tool_type', 'agent_class']);
        $page = (int) $request->get('page', 1);
        $result = $this->queryToolCalls($filters, 25, $page);

        return view('ai-ledger::tool-calls.index', compact('result', 'filters'));
    }

    public function show(string $toolInvocationId)
    {
        $toolCall = $this->driver->getToolCall($toolInvocationId);

        if ($toolCall === null) {
            return response()->view('ai-ledger::tool-calls.not-found', [], 404);
        }

        return view('ai-ledger::tool-calls.show', compact('toolCall'));
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $filters = $request->only(['tool_name', 'tool_type', 'agent_class']);
        $page = (int) $request->get('page', 1);

        return response()->json($this->queryToolCalls($filters, 25, $page));
    }

    public function apiShow(string $toolInvocationId): JsonResponse
    {
        $toolCall = $this->driver->getToolCall($toolInvocationId);

        abort_if($toolCall === null, 404);

        return response()->json($toolCall);
    }

    private function queryToolCalls(array $filters, int $perPage, int $page): array
    {
        // Only DatabaseDriver supports filtered tool call queries
        if (! ($this->driver instanceof DatabaseDriver)) {
            return ['data' => [], 'total' => 0, 'per_page' => $perPage, 'current_page' => $page];
        }

        $connection = config('ai-ledger.drivers.database.connection');
        $query = DB::connection($connection)->table('ai_ledger_tool_calls')->orderByDesc('created_at');

        if (! empty($filters['tool_name'])) {
            $query->where('tool_name', 'like', '%'.$filters['tool_name'].'%');
        }
        if (! empty($filters['tool_type'])) {
            $query->where('tool_type', $filters['tool_type']);
        }
        if (! empty($filters['agent_class'])) {
            $query->where('agent_class', 'like', '%'.$filters['agent_class'].'%');
        }

        $total = $query->count();
        $records = $query->offset(($page - 1) * $perPage)->limit($perPage)->get()->map(fn ($r) => (array) $r)->toArray();

        return compact('total', 'perPage', 'page') + ['data' => $records, 'per_page' => $perPage, 'current_page' => $page];
    }
}
