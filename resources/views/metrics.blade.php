@extends('ai-ledger::layout')

@section('title', 'Metrics')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Metrics</h2>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- By Model -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="font-semibold text-gray-700">By Model</h3>
        </div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Calls</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Avg Duration</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($byModel as $row)
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-900">{{ $row->model }}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right">{{ number_format($row->calls) }}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right">{{ $row->total_cost !== null ? '$'.number_format($row->total_cost, 4) : '—' }}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right">{{ $row->avg_duration ? round($row->avg_duration).' ms' : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400 text-sm">No data yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- By Agent -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="font-semibold text-gray-700">By Agent</h3>
        </div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agent</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Calls</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($byAgent as $row)
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-900" title="{{ $row->agent_class }}">{{ class_basename($row->agent_class) }}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right">{{ number_format($row->calls) }}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right">{{ $row->total_cost !== null ? '$'.number_format($row->total_cost, 4) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400 text-sm">No data yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- By Day -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="font-semibold text-gray-700">By Day (last 30 days)</h3>
    </div>
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Calls</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Cost</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @forelse(array_reverse((array)$byDay) as $row)
            <tr>
                <td class="px-6 py-3 text-sm text-gray-900">{{ $row->date }}</td>
                <td class="px-6 py-3 text-sm text-gray-600 text-right">{{ number_format($row->calls) }}</td>
                <td class="px-6 py-3 text-sm text-gray-600 text-right">{{ $row->total_cost !== null ? '$'.number_format($row->total_cost, 4) : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="3" class="px-6 py-6 text-center text-gray-400 text-sm">No data yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
