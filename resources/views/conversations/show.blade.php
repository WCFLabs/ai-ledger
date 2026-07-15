@extends('ai-ledger::layout')

@section('title', 'Conversation Detail')

@section('content')
<div class="mb-6 flex items-center gap-4">
    <a href="{{ route('ai-ledger.conversations.index') }}" class="text-blue-600 hover:underline text-sm">← Conversations</a>
    <h2 class="text-2xl font-bold text-gray-900">Conversation Detail</h2>
</div>

<!-- Summary -->
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <div class="text-xs font-mono text-gray-400 break-all mb-4">{{ $summary['conversation_id'] }}</div>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm">
        <div>
            <div class="text-gray-500">Turns</div>
            <div class="text-lg font-semibold text-gray-900">{{ number_format($summary['turns']) }}</div>
        </div>
        <div>
            <div class="text-gray-500">Attachments</div>
            <div class="text-lg font-semibold text-gray-900">{{ number_format($summary['attachments_count']) }}</div>
        </div>
        <div>
            <div class="text-gray-500">Tokens</div>
            <div class="text-lg font-semibold text-gray-900">{{ number_format($summary['total_tokens']) }}</div>
        </div>
        <div>
            <div class="text-gray-500">Est. cost</div>
            <div class="text-lg font-semibold text-gray-900">${{ number_format($summary['total_cost_usd'], 6) }}</div>
        </div>
        <div>
            <div class="text-gray-500">Timespan</div>
            <div class="text-sm text-gray-700">
                {{ $summary['started_at'] ? \Carbon\Carbon::parse($summary['started_at'])->format('Y-m-d H:i') : '—' }}
                @if($summary['last_activity'] && $summary['last_activity'] !== $summary['started_at'])
                → {{ \Carbon\Carbon::parse($summary['last_activity'])->format('H:i:s') }}
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Turns -->
<div class="space-y-4">
    @foreach($invocations as $i => $inv)
    @php
        $attachments = is_array($inv['attachments'] ?? null)
            ? $inv['attachments']
            : (json_decode($inv['attachments'] ?? '[]', true) ?: []);
        $statusColors = ['completed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'started' => 'bg-yellow-100 text-yellow-800'];
    @endphp
    <div class="bg-white rounded-lg shadow p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold text-gray-400">Turn {{ $i + 1 }}</span>
                <span class="font-mono text-sm text-gray-900" title="{{ $inv['agent_class'] ?? '' }}">{{ class_basename($inv['agent_class'] ?? '') }}</span>
                <span class="text-xs text-gray-500">{{ $inv['provider'] ?? '' }} / {{ $inv['model'] ?? '' }}</span>
                <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $statusColors[$inv['status'] ?? ''] ?? 'bg-gray-100 text-gray-800' }}">{{ $inv['status'] ?? '' }}</span>
                @if(count($attachments) > 0)
                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">{{ count($attachments) }} attachment{{ count($attachments) === 1 ? '' : 's' }}</span>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-400">{{ ($inv['created_at'] ?? null) ? \Carbon\Carbon::parse($inv['created_at'])->format('H:i:s') : '' }}</span>
                <a href="{{ route('ai-ledger.invocations.show', $inv['invocation_id']) }}" class="text-blue-600 text-sm hover:underline">View invocation</a>
            </div>
        </div>
        @if(count($attachments) > 0)
        <div class="border-t border-gray-100 pt-2">
            @include('ai-ledger::partials.attachments', ['attachments' => $attachments])
        </div>
        @endif
    </div>
    @endforeach
</div>
@endsection
