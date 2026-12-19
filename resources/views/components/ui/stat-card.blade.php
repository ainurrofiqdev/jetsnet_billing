@props([
    'title',
    'value',
    'icon' => null,
    'trend' => null,
    'trendType' => 'neutral',
    'subtitle' => null,
    'color' => 'navy',
])

@php
    $iconWrappers = [
        'navy' => 'bg-navy-50 text-navy-900 ring-1 ring-navy-900/10',
        'blue' => 'bg-brand-50 text-brand-600 ring-1 ring-brand-600/10',
        'success' => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10',
        'warning' => 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10',
        'danger' => 'bg-red-50 text-red-600 ring-1 ring-red-600/10',
    ];

    $trendBadges = [
        'up' => 'bg-emerald-50 text-emerald-700',
        'down' => 'bg-red-50 text-red-700',
        'neutral' => 'bg-slate-100 text-slate-600',
    ];

    $iconWrapperClass = $iconWrappers[$color] ?? $iconWrappers['navy'];
    $trendBadgeClass = $trendBadges[$trendType] ?? $trendBadges['neutral'];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl bg-white border border-slate-200 p-5 shadow-card transition-shadow hover:shadow-md']) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 truncate">
                {{ $title }}
            </p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                {{ $value }}
            </p>
        </div>

        @if ($icon)
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $iconWrapperClass }}">
                <x-dynamic-component :component="'lucide-' . $icon" class="w-5 h-5" />
            </div>
        @endif
    </div>

    @if ($trend || $subtitle)
        <div class="mt-3.5 flex items-center gap-2 text-xs">
            @if ($trend)
                <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 font-semibold {{ $trendBadgeClass }}">
                    @if ($trendType === 'up')
                        <x-lucide-trending-up class="w-3.5 h-3.5" />
                    @elseif ($trendType === 'down')
                        <x-lucide-trending-down class="w-3.5 h-3.5" />
                    @else
                        <x-lucide-minus class="w-3.5 h-3.5" />
                    @endif
                    {{ $trend }}
                </span>
            @endif

            @if ($subtitle)
                <span class="text-slate-500 truncate">{{ $subtitle }}</span>
            @endif
        </div>
    @endif
</div>
