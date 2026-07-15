@php
    $categoryColors = [
        'image' => 'bg-blue-100 text-blue-800',
        'document' => 'bg-purple-100 text-purple-800',
        'audio' => 'bg-orange-100 text-orange-800',
        'file' => 'bg-gray-100 text-gray-800',
    ];
@endphp

@forelse($attachments as $att)
<div class="flex items-center gap-3 py-2 border-b border-gray-100 last:border-0 text-sm">
    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $categoryColors[$att['category'] ?? 'file'] ?? $categoryColors['file'] }}">
        {{ $att['category'] ?? 'file' }}
    </span>
    <span class="font-mono text-gray-900 truncate max-w-xs" title="{{ $att['name'] ?? '' }}">{{ $att['name'] ?? '(unnamed)' }}</span>
    @if(!empty($att['type']))
    <span class="text-xs text-gray-400">{{ $att['type'] }}</span>
    @endif
    @if(!empty($att['mime']))
    <span class="text-xs text-gray-400">{{ $att['mime'] }}</span>
    @endif
    @if(!empty($att['bytes']))
    <span class="text-xs text-gray-400">{{ number_format($att['bytes'] / 1024, 1) }} KB</span>
    @endif
    @if(!empty($att['disk']))
    <span class="text-xs text-gray-400" title="{{ $att['path'] ?? '' }}">disk: {{ $att['disk'] }}</span>
    @endif
    @if(!empty($att['url']))
    <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="text-xs text-blue-600 hover:underline truncate max-w-xs">{{ $att['url'] }}</a>
    @endif
    @if(!empty($att['id']))
    <span class="text-xs text-gray-400 font-mono">id: {{ $att['id'] }}</span>
    @endif
</div>
@empty
<p class="text-gray-400 text-sm">No attachments for this invocation.</p>
@endforelse
