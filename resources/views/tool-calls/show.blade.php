@extends('ai-ledger::layout')

@section('title', 'Tool Call Detail')

@section('content')
<div class="mb-6 flex items-center gap-4">
    <a href="{{ route('ai-ledger.tool-calls.index') }}" class="text-blue-600 hover:underline text-sm">← Tool Calls</a>
    <h2 class="text-2xl font-bold text-gray-900">Tool Call Detail</h2>
    @php
        $typeColors = ['agent' => 'bg-blue-100 text-blue-800', 'mcp_server' => 'bg-purple-100 text-purple-800', 'mcp_client' => 'bg-orange-100 text-orange-800'];
        $statusColors = ['completed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'started' => 'bg-yellow-100 text-yellow-800'];
    @endphp
    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $typeColors[$toolCall['tool_type']] ?? 'bg-gray-100 text-gray-800' }}">{{ $toolCall['tool_type'] }}</span>
    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $statusColors[$toolCall['status']] ?? '' }}">{{ $toolCall['status'] }}</span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Metadata -->
    <div class="bg-white rounded-lg shadow p-6 space-y-3 text-sm">
        <h3 class="font-semibold text-gray-700 text-base mb-4">Metadata</h3>
        <div><span class="text-gray-500">Tool name:</span> <span class="font-medium">{{ $toolCall['tool_name'] }}</span></div>
        <div><span class="text-gray-500">Tool class:</span> <span class="font-mono text-xs" title="{{ $toolCall['tool_class'] }}">{{ class_basename($toolCall['tool_class']) }}</span></div>
        <div><span class="text-gray-500">Type:</span> {{ $toolCall['tool_type'] }}</div>
        <div><span class="text-gray-500">Status:</span> {{ $toolCall['status'] }}</div>
        @if($toolCall['agent_class'])
        <div><span class="text-gray-500">Agent:</span> <span class="font-mono text-xs" title="{{ $toolCall['agent_class'] }}">{{ class_basename($toolCall['agent_class']) }}</span></div>
        @endif
        <div><span class="text-gray-500">Duration:</span> {{ $toolCall['duration_ms'] !== null ? $toolCall['duration_ms'].' ms' : '—' }}</div>
        @if($toolCall['tags'])
        <div>
            <span class="text-gray-500">Tags:</span>
            @foreach(json_decode($toolCall['tags'], true) ?? [] as $tag)
            <span class="ml-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded-full">{{ $tag }}</span>
            @endforeach
        </div>
        @endif
        <hr>
        @if($toolCall['invocation_id'])
        <div>
            <span class="text-gray-500">Invocation:</span>
            <a href="{{ route('ai-ledger.invocations.show', $toolCall['invocation_id']) }}" class="text-blue-600 hover:underline font-mono text-xs">{{ $toolCall['invocation_id'] }}</a>
        </div>
        @endif
        <hr>
        <div><span class="text-gray-500">Created:</span> {{ \Carbon\Carbon::parse($toolCall['created_at'])->format('Y-m-d H:i:s') }}</div>
        <div class="text-xs font-mono text-gray-400 break-all">{{ $toolCall['tool_invocation_id'] }}</div>
    </div>

    <!-- Arguments & Result -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-700 text-base mb-4">Arguments</h3>
            @if($toolCall['arguments'])
            <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto whitespace-pre-wrap">{{ json_encode(json_decode($toolCall['arguments']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @else
            <p class="text-gray-400 text-sm">No arguments recorded.</p>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-gray-700 text-base mb-4">Result</h3>
            @if($toolCall['result'])
            <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto whitespace-pre-wrap">{{ $toolCall['result'] }}</pre>
            @else
            <p class="text-gray-400 text-sm">No result recorded.</p>
            @endif
        </div>
    </div>
</div>
@endsection
