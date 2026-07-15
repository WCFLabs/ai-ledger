@extends('ai-ledger::layout')

@section('title', 'Conversations')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Conversations</h2>
</div>

<!-- Filters -->
<form method="GET" action="{{ route('ai-ledger.conversations.index') }}" class="bg-white rounded-lg shadow p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <input type="number" name="user_id" value="{{ $filters['user_id'] ?? '' }}"
               placeholder="User ID" min="1" class="border border-gray-300 rounded px-3 py-2 text-sm">
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
               class="border border-gray-300 rounded px-3 py-2 text-sm">
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
               class="border border-gray-300 rounded px-3 py-2 text-sm">
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">Filter</button>
            <a href="{{ route('ai-ledger.conversations.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300">Reset</a>
        </div>
    </div>
</form>

<!-- Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Conversation</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Turns</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Attachments</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tokens</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last activity</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($result['data'] as $conv)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 text-sm font-mono text-gray-900" title="{{ $conv['conversation_id'] }}">
                    {{ \Illuminate\Support\Str::limit($conv['conversation_id'], 18) }}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ number_format($conv['turns'] ?? 0) }}</td>
                <td class="px-6 py-4 text-sm">
                    @if(($conv['attachments_count'] ?? 0) > 0)
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">{{ number_format($conv['attachments_count']) }}</span>
                    @else
                    <span class="text-gray-400">—</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ number_format($conv['total_tokens'] ?? 0) }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ ($conv['total_cost_usd'] ?? null) !== null ? '$'.number_format($conv['total_cost_usd'], 6) : '—' }}
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                    {{ ($conv['last_activity'] ?? null) ? \Carbon\Carbon::parse($conv['last_activity'])->diffForHumans() : '—' }}
                </td>
                <td class="px-6 py-4 text-right">
                    <a href="{{ route('ai-ledger.conversations.show', $conv['conversation_id']) }}" class="text-blue-600 text-sm hover:underline">View</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-gray-400 text-sm">No conversations found.</td>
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
