@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'loading' => false,
])

@php
    $variants = [
        'primary' => 'bg-navy-900 text-white hover:bg-navy-800 focus-visible:ring-navy-900 border border-transparent shadow-xs',
        'secondary' => 'bg-slate-100 text-slate-800 hover:bg-slate-200 focus-visible:ring-slate-400 border border-transparent',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-600 border border-transparent shadow-xs',
        'outline' => 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 hover:border-slate-400 focus-visible:ring-brand-500 shadow-xs',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs gap-1.5 rounded-lg',
        'md' => 'px-4 py-2 text-sm gap-2 rounded-lg',
        'lg' => 'px-5 py-2.5 text-base gap-2 rounded-xl',
    ];

    $iconSizes = [
        'sm' => 'w-3.5 h-3.5',
        'md' => 'w-4 h-4',
        'lg' => 'w-5 h-5',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $iconClass = ($iconSizes[$size] ?? $iconSizes['md']) . ' shrink-0';

    $baseClass = 'inline-flex items-center justify-center font-medium transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none cursor-pointer select-none whitespace-nowrap';
    $classes = "$baseClass $variantClass $sizeClass";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <x-lucide-loader-circle class="{{ $iconClass }} animate-spin" />
        @elseif ($icon && $iconPosition === 'left')
            <x-dynamic-component :component="'lucide-' . $icon" class="{{ $iconClass }}" />
        @endif

        <span>{{ $slot }}</span>

        @if (!$loading && $icon && $iconPosition === 'right')
            <x-dynamic-component :component="'lucide-' . $icon" class="{{ $iconClass }}" />
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($loading) disabled @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <x-lucide-loader-circle class="{{ $iconClass }} animate-spin" />
        @elseif ($icon && $iconPosition === 'left')
            <x-dynamic-component :component="'lucide-' . $icon" class="{{ $iconClass }}" />
        @endif

        <span>{{ $slot }}</span>

        @if (!$loading && $icon && $iconPosition === 'right')
            <x-dynamic-component :component="'lucide-' . $icon" class="{{ $iconClass }}" />
        @endif
    </button>
@endif
