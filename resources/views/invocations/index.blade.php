@extends('ai-ledger::layout')

@section('title', 'Invocations')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Invocations</h2>
</div>

<!-- Filters -->
<form method="GET" action="{{ route('ai-ledger.invocations.index') }}" class="bg-white rounded-lg shadow p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <input type="text" name="agent_class" value="{{ $filters['agent_class'] ?? '' }}"
               placeholder="Agent class" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <input type="text" name="model" value="{{ $filters['model'] ?? '' }}"
               placeholder="Model" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <input type="text" name="provider" value="{{ $filters['provider'] ?? '' }}"
               placeholder="Provider" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <input type="number" name="user_id" value="{{ $filters['user_id'] ?? '' }}"
               placeholder="User ID" min="1" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <select name="status" class="border border-gray-300 rounded px-3 py-2 text-sm">
            <option value="">All statuses</option>
            <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
            <option value="started" {{ ($filters['status'] ?? '') === 'started' ? 'selected' : '' }}>Started</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">Filter</button>
            <a href="{{ route('ai-ledger.invocations.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300">Reset</a>
        </div>
    </div>
</form>

<!-- Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agent</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Provider / Model</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tokens</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($result['data'] as $inv)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 text-sm text-gray-900">
                    <span title="{{ $inv['agent_class'] }}" class="truncate-tooltip cursor-help">
                        {{ class_basename($inv['agent_class']) }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $inv['provider'] }} / {{ $inv['model'] }}
                </td>
                <td class="px-6 py-4">
                    @php
                        $colors = ['completed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'started' => 'bg-yellow-100 text-yellow-800'];
                    @endphp
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $colors[$inv['status']] ?? 'bg-gray-100 text-gray-800' }}">
                        {{ $inv['status'] }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ number_format(($inv['prompt_tokens'] ?? 0) + ($inv['completion_tokens'] ?? 0)) }}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $inv['estimated_cost_usd'] !== null ? '$'.number_format($inv['estimated_cost_usd'], 6) : '—' }}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $inv['duration_ms'] !== null ? $inv['duration_ms'].' ms' : '—' }}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $inv['created_at'] ? \Carbon\Carbon::parse($inv['created_at'])->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <a href="{{ route('ai-ledger.invocations.show', $inv['invocation_id']) }}" class="text-blue-600 text-sm hover:underline">View</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="px-6 py-8 text-center text-gray-400 text-sm">No invocations found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Pagination -->
    @if($result['total'] > $result['per_page'])
    <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>Showing {{ (($result['current_page'] - 1) * $result['per_page']) + 1 }}–{{ min($result['current_page'] * $result['per_page'], $result['total']) }} of {{ number_format($result['total']) }}</span>
        <div class="flex gap-2">
            @if($result['current_page'] > 1)
            <a href="{{ request()->fullUrlWithQuery(['page' => $result['current_page'] - 1]) }}" class="px-3 py-1 border rounded hover:bg-gray-50">Previous</a>
            @endif
            @if($result['current_page'] * $result['per_page'] < $result['total'])
            <a href="{{ request()->fullUrlWithQuery(['page' => $result['current_page'] + 1]) }}" class="px-3 py-1 border rounded hover:bg-gray-50">Next</a>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
