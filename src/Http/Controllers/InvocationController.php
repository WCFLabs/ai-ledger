<?php

namespace WCFLabs\AiLedger\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class InvocationController extends Controller
{
    public function __construct(private readonly StorageDriver $driver) {}

    public function index(Request $request)
    {
        $filters = $request->only(['agent_class', 'model', 'provider', 'status', 'user_id', 'date_from', 'date_to']);
        $page = (int) $request->get('page', 1);
        $result = $this->driver->getInvocations($filters, 25, $page);

        return view('ai-ledger::invocations.index', compact('result', 'filters'));
    }

    public function show(string $invocationId)
    {
        $invocation = $this->driver->getInvocation($invocationId);

        abort_if(! $invocation, 404);

        $toolCalls = $this->driver->getToolCallsForInvocation($invocationId);
        $failovers = $this->driver->getFailoversForInvocation($invocationId);

        return view('ai-ledger::invocations.show', compact('invocation', 'toolCalls', 'failovers'));
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $filters = $request->only(['agent_class', 'model', 'provider', 'status', 'user_id', 'date_from', 'date_to']);
        $page = (int) $request->get('page', 1);

        return response()->json($this->driver->getInvocations($filters, 25, $page));
    }

    public function apiShow(string $invocationId): JsonResponse
    {
        $invocation = $this->driver->getInvocation($invocationId);

        abort_if(! $invocation, 404);

        $toolCalls = $this->driver->getToolCallsForInvocation($invocationId);
        $failovers = $this->driver->getFailoversForInvocation($invocationId);

        return response()->json(compact('invocation', 'toolCalls', 'failovers'));
    }
}
