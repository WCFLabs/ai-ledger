@extends('ai-ledger::layout')

@section('title', 'Tool Call Not Found')

@section('content')
<div class="mb-6 flex items-center gap-4">
    <a href="{{ route('ai-ledger.tool-calls.index') }}" class="text-blue-600 hover:underline text-sm">← Tool Calls</a>
    <h2 class="text-2xl font-bold text-gray-900">Tool Call Not Found</h2>
</div>

<div class="bg-white rounded-lg shadow p-8 text-center max-w-lg mx-auto mt-12">
    <p class="text-gray-500 text-sm mb-2">This tool call could not be found.</p>
    @if(config('ai-ledger.driver') === 'file')
    <p class="text-gray-400 text-xs">Individual tool call lookups are not supported by the <code class="bg-gray-100 px-1 rounded">file</code> driver. Switch to the <code class="bg-gray-100 px-1 rounded">database</code> driver to use this feature.</p>
    @endif
</div>
@endsection
