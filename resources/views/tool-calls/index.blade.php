@extends('ai-ledger::layout')

@section('title', 'Tool Calls')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Tool Calls</h2>
</div>

<!-- Filters -->
<form method="GET" action="{{ route('ai-ledger.tool-calls.index') }}" class="bg-white rounded-lg shadow p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <input type="text" name="tool_name" value="{{ $filters['tool_name'] ?? '' }}"
               placeholder="Tool name" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <select name="tool_type" class="border border-gray-300 rounded px-3 py-2 text-sm">
            <option value="">All types</option>
            <option value="agent" {{ ($filters['tool_type'] ?? '') === 'agent' ? 'selected' : '' }}>Agent</option>
            <option value="mcp_server" {{ ($filters['tool_type'] ?? '') === 'mcp_server' ? 'selected' : '' }}>MCP Server</option>
            <option value="mcp_client" {{ ($filters['tool_type'] ?? '') === 'mcp_client' ? 'selected' : '' }}>MCP Client</option>
        </select>
        <input type="text" name="agent_class" value="{{ $filters['agent_class'] ?? '' }}"
               placeholder="Agent class" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">Filter</button>
            <a href="{{ route('ai-ledger.tool-calls.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300">Reset</a>
        </div>
    </div>
</form>

<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tool</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agent</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($result['data'] as $tc)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $tc['tool_name'] }}</td>
                <td class="px-6 py-4">
                    @php
                        $typeColors = ['agent' => 'bg-blue-100 text-blue-800', 'mcp_server' => 'bg-purple-100 text-purple-800', 'mcp_client' => 'bg-orange-100 text-orange-800'];
                    @endphp
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $typeColors[$tc['tool_type']] ?? 'bg-gray-100 text-gray-800' }}">
                        {{ $tc['tool_type'] }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    @if($tc['agent_class'])
                    <span title="{{ $tc['agent_class'] }}" class="truncate-tooltip cursor-help">{{ class_basename($tc['agent_class']) }}</span>
                    @else
                    —
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $tc['duration_ms'] !== null ? $tc['duration_ms'].' ms' : '—' }}</td>
                <td class="px-6 py-4">
                    @php $statusColors = ['completed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'started' => 'bg-yellow-100 text-yellow-800']; @endphp
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $statusColors[$tc['status']] ?? '' }}">{{ $tc['status'] }}</span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ $tc['created_at'] ? \Carbon\Carbon::parse($tc['created_at'])->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('ai-ledger.tool-calls.show', $tc['tool_invocation_id']) }}" class="text-blue-600 text-sm hover:underline">Details</a>
                        @if($tc['invocation_id'])
                        <a href="{{ route('ai-ledger.invocations.show', $tc['invocation_id']) }}" class="text-blue-600 text-sm hover:underline">Invocation</a>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-gray-400 text-sm">No tool calls found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if(($result['total'] ?? 0) > ($result['per_page'] ?? 25))
    <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between text-sm text-gray-600">
        <span>{{ number_format($result['total']) }} total</span>
        <div class="flex gap-2">
            @if(($result['current_page'] ?? 1) > 1)
            <a href="{{ request()->fullUrlWithQuery(['page' => $result['current_page'] - 1]) }}" class="px-3 py-1 border rounded hover:bg-gray-50">Previous</a>
            @endif
            @if(($result['current_page'] ?? 1) * ($result['per_page'] ?? 25) < $result['total'])
            <a href="{{ request()->fullUrlWithQuery(['page' => $result['current_page'] + 1]) }}" class="px-3 py-1 border rounded hover:bg-gray-50">Next</a>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
