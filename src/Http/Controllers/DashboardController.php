<?php

namespace WCFLabs\AiLedger\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use WCFLabs\AiLedger\Contracts\StorageDriver;

final class DashboardController extends Controller
{
    public function __construct(private readonly StorageDriver $driver) {}

    public function index()
    {
        return view('ai-ledger::dashboard');
    }

    public function summary(Request $request): JsonResponse
    {
        $period = $request->get('period', '24h');

        return response()->json($this->driver->getMetricsSummary($period));
    }

    public function chart(Request $request, string $metric): JsonResponse
    {
        $days = (int) $request->get('days', 14);

        return response()->json($this->driver->getChartData($metric, $days));
    }
}
