@props([
    'items' => [],
])

@if (count($items) > 0)
    <nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center flex-wrap gap-1.5 text-xs sm:text-sm']) }}>
        @foreach ($items as $item)
            @if (!$loop->first)
                <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400 shrink-0" />
            @endif

            @if (!$loop->last && !empty($item['url']))
                <a
                    href="{{ $item['url'] }}"
                    class="font-medium text-slate-500 hover:text-navy-900 transition-colors"
                >
                    {{ $item['label'] }}
                </a>
            @else
                <span class="font-semibold text-slate-800">
                    {{ $item['label'] }}
                </span>
            @endif
        @endforeach
    </nav>
@endif
