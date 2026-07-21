@extends('ai-ledger::layout')

@section('title', 'Invocation Detail')

@section('content')
<div class="mb-6 flex items-center gap-4">
    <a href="{{ route('ai-ledger.invocations.index') }}" class="text-blue-600 hover:underline text-sm">← Invocations</a>
    <h2 class="text-2xl font-bold text-gray-900">Invocation Detail</h2>
    @php $colors = ['completed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'started' => 'bg-yellow-100 text-yellow-800']; @endphp
    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $colors[$invocation['status']] ?? '' }}">{{ $invocation['status'] }}</span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Metadata -->
    <div class="bg-white rounded-lg shadow p-6 space-y-3 text-sm">
        <h3 class="font-semibold text-gray-700 text-base mb-4">Metadata</h3>
        <div><span class="text-gray-500">Agent:</span> <span class="font-mono" title="{{ $invocation['agent_class'] }}">{{ class_basename($invocation['agent_class']) }}</span></div>
        <div><span class="text-gray-500">Provider:</span> {{ $invocation['provider'] }}</div>
        <div><span class="text-gray-500">Model:</span> {{ $invocation['model'] }}</div>
        <div><span class="text-gray-500">Streaming:</span> {{ $invocation['is_streaming'] ? 'Yes' : 'No' }}</div>
        <div><span class="text-gray-500">Steps:</span> {{ $invocation['steps_count'] ?? 0 }}</div>
        <div><span class="text-gray-500">Finish reason:</span> {{ $invocation['finish_reason'] ?? '—' }}</div>
        <hr>
        <div><span class="text-gray-500">Prompt tokens:</span> {{ number_format($invocation['prompt_tokens'] ?? 0) }}</div>
        <div><span class="text-gray-500">Completion tokens:</span> {{ number_format($invocation['completion_tokens'] ?? 0) }}</div>
        @if(($invocation['cache_read_input_tokens'] ?? 0) > 0)
        <div><span class="text-gray-500">Cache read tokens:</span> {{ number_format($invocation['cache_read_input_tokens']) }}</div>
        @endif
        @if(($invocation['cache_write_input_tokens'] ?? 0) > 0)
        <div><span class="text-gray-500">Cache write tokens:</span> {{ number_format($invocation['cache_write_input_tokens']) }}</div>
        @endif
        @if(($invocation['reasoning_tokens'] ?? 0) > 0)
        <div><span class="text-gray-500">Reasoning tokens:</span> {{ number_format($invocation['reasoning_tokens']) }}</div>
        @endif
        <hr>
        <div><span class="text-gray-500">Est. cost:</span> {{ $invocation['estimated_cost_usd'] !== null ? '$'.number_format($invocation['estimated_cost_usd'], 8) : '—' }}</div>
        <div><span class="text-gray-500">Duration:</span> {{ $invocation['duration_ms'] !== null ? $invocation['duration_ms'].' ms' : '—' }}</div>
        @if($invocation['conversation_id'])
        <div><span class="text-gray-500">Conversation ID:</span> <span class="font-mono text-xs">{{ $invocation['conversation_id'] }}</span></div>
        @endif
        @if($invocation['user_id'])
        <div><span class="text-gray-500">User ID:</span> {{ $invocation['user_id'] }}</div>
        @endif
        @if($invocation['tags'])
        <div>
            <span class="text-gray-500">Tags:</span>
            @foreach(json_decode($invocation['tags'], true) ?? [] as $tag)
            <span class="ml-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded-full">{{ $tag }}</span>
            @endforeach
        </div>
        @endif
        <hr>
        <div><span class="text-gray-500">Created:</span> {{ \Carbon\Carbon::parse($invocation['created_at'])->format('Y-m-d H:i:s') }}</div>
        <div class="text-xs font-mono text-gray-400 break-all">{{ $invocation['invocation_id'] }}</div>
    </div>

    <!-- Tabs -->
    <div class="lg:col-span-2" x-data="{ tab: 'prompt' }">
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 flex flex-wrap">
                @php
                    $tabs = ['prompt' => 'Prompt'];
                    if (! empty($invocation['system_prompt'])) {
                        $tabs['system'] = 'System';
                    }
                    if (! empty($invocation['messages'])) {
                        $tabs['messages'] = 'Messages';
                    }
                    $tabs += ['response' => 'Response', 'tools' => 'Tool Calls ('.count($toolCalls).')', 'citations' => 'Citations'];
                    if (count($failovers) > 0) {
                        $tabs['failovers'] = 'Failovers ('.count($failovers).')';
                    }
                @endphp
                @foreach($tabs as $t => $label)
                <button @click="tab = '{{ $t }}'"
                        :class="tab === '{{ $t }}' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500 hover:text-gray-700'"
                        class="px-4 py-3 text-sm font-medium">{{ $label }}</button>
                @endforeach
            </div>

            <div class="p-6">
                <!-- Prompt -->
                <div x-show="tab === 'prompt'">
                    @if($invocation['prompt'])
                    <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto max-h-96 whitespace-pre-wrap">{{ $invocation['prompt'] }}</pre>
                    @else
                    <p class="text-gray-400 text-sm">Prompt recording is disabled.</p>
                    @endif
                </div>

                <!-- System Prompt -->
                @if(! empty($invocation['system_prompt']))
                <div x-show="tab === 'system'" x-cloak>
                    <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto max-h-96 whitespace-pre-wrap">{{ $invocation['system_prompt'] }}</pre>
                </div>
                @endif

                <!-- Messages -->
                @if(! empty($invocation['messages']))
                <div x-show="tab === 'messages'" x-cloak>
                    <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto max-h-96 whitespace-pre-wrap">{{ json_encode(json_decode($invocation['messages']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
                @endif

                <!-- Response -->
                <div x-show="tab === 'response'" x-cloak>
                    @if($invocation['response_text'])
                    <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto max-h-96 whitespace-pre-wrap">{{ $invocation['response_text'] }}</pre>
                    @else
                    <p class="text-gray-400 text-sm">Response recording is disabled or the invocation has not completed.</p>
                    @endif
                </div>

                <!-- Tool Calls -->
                <div x-show="tab === 'tools'" x-cloak>
                    @forelse($toolCalls as $tc)
                    <div x-data="{ open: false }" class="mb-4 border border-gray-200 rounded-lg overflow-hidden">
                        <button @click="open = !open" class="w-full flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 text-left">
                            <div class="flex items-center gap-3">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full
                                    {{ $tc['tool_type'] === 'mcp_server' ? 'bg-purple-100 text-purple-800' : ($tc['tool_type'] === 'mcp_client' ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ $tc['tool_type'] }}
                                </span>
                                <a href="{{ route('ai-ledger.tool-calls.show', $tc['tool_invocation_id']) }}" class="font-medium text-sm text-blue-600 hover:underline" @click.stop>{{ $tc['tool_name'] }}</a>
                                <span class="text-xs text-gray-400">{{ $tc['duration_ms'] !== null ? $tc['duration_ms'].' ms' : '' }}</span>
                            </div>
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $tc['status'] === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $tc['status'] }}</span>
                        </button>
                        <div x-show="open" x-cloak class="p-4 space-y-3">
                            @if($tc['arguments'])
                            <div>
                                <p class="text-xs font-medium text-gray-500 mb-1">Arguments</p>
                                <pre class="bg-gray-50 rounded p-3 text-xs font-mono overflow-auto max-h-40 whitespace-pre-wrap">{{ json_encode(json_decode($tc['arguments']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                            @endif
                            @if($tc['result'])
                            <div>
                                <p class="text-xs font-medium text-gray-500 mb-1">Result</p>
                                <pre class="bg-gray-50 rounded p-3 text-xs font-mono overflow-auto max-h-40 whitespace-pre-wrap">{{ $tc['result'] }}</pre>
                            </div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <p class="text-gray-400 text-sm">No tool calls for this invocation.</p>
                    @endforelse
                </div>

                <!-- Citations -->
                <div x-show="tab === 'citations'" x-cloak>
                    @if($invocation['citations'])
                    <pre class="bg-gray-50 rounded p-4 text-xs font-mono overflow-auto max-h-96 whitespace-pre-wrap">{{ json_encode(json_decode($invocation['citations']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    @else
                    <p class="text-gray-400 text-sm">No citations for this invocation.</p>
                    @endif
                </div>

                <!-- Failovers -->
                @if(count($failovers) > 0)
                <div x-show="tab === 'failovers'" x-cloak>
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr>
                                <th class="pb-3 text-left text-xs font-medium text-gray-500 uppercase">From Provider</th>
                                <th class="pb-3 text-left text-xs font-medium text-gray-500 uppercase">From Model</th>
                                <th class="pb-3 text-left text-xs font-medium text-gray-500 uppercase">Exception</th>
                                <th class="pb-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
                                <th class="pb-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($failovers as $fo)
                            <tr>
                                <td class="py-3 pr-4 text-gray-700">{{ $fo['from_provider'] }}</td>
                                <td class="py-3 pr-4 text-gray-700 font-mono text-xs">{{ $fo['from_model'] }}</td>
                                <td class="py-3 pr-4 text-gray-500 font-mono text-xs" title="{{ $fo['exception_class'] }}">{{ class_basename($fo['exception_class']) }}</td>
                                <td class="py-3 pr-4 text-gray-500 text-xs max-w-xs truncate" title="{{ $fo['exception_message'] }}">{{ $fo['exception_message'] }}</td>
                                <td class="py-3 text-gray-400 text-xs whitespace-nowrap">{{ \Carbon\Carbon::parse($fo['created_at'])->format('H:i:s') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
