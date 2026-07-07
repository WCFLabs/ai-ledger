<?php

namespace WCFLabs\AiLedger\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use WCFLabs\AiLedger\Contracts\StorageDriver;
use WCFLabs\AiLedger\Drivers\DatabaseDriver;

final class MetricsController extends Controller
{
    public function __construct(private readonly StorageDriver $driver) {}

    public function index()
    {
        $byModel = [];
        $byAgent = [];
        $byDay = [];

        if ($this->driver instanceof DatabaseDriver) {
            $connection = config('ai-ledger.drivers.database.connection');
            $db = DB::connection($connection);

            $byModel = $db->table('ai_ledger_invocations')
                ->selectRaw('model, COUNT(*) as calls, SUM(estimated_cost_usd) as total_cost, AVG(duration_ms) as avg_duration')
                ->groupBy('model')
                ->orderByDesc('calls')
                ->get()->toArray();

            $byAgent = $db->table('ai_ledger_invocations')
                ->selectRaw('agent_class, COUNT(*) as calls, SUM(estimated_cost_usd) as total_cost')
                ->groupBy('agent_class')
                ->orderByDesc('calls')
                ->get()->toArray();

            $byDay = $db->table('ai_ledger_invocations')
                ->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('DATE(created_at) as date, COUNT(*) as calls, SUM(estimated_cost_usd) as total_cost')
                ->groupBy('date')
                ->orderBy('date')
                ->get()->toArray();
        }

        return view('ai-ledger::metrics', compact('byModel', 'byAgent', 'byDay'));
    }
}
