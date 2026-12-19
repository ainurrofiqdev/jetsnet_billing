@props([
    'href' => null,
    'icon' => null,
    'variant' => 'default',
])

@php
    $variants = [
        'default' => 'text-slate-700 hover:bg-slate-50 hover:text-navy-900',
        'danger' => 'text-red-600 hover:bg-red-50 hover:text-red-700',
    ];

    $variantClass = $variants[$variant] ?? $variants['default'];
    $classes = "w-full flex items-center gap-2.5 px-3.5 py-2 text-sm font-medium transition-colors text-left cursor-pointer $variantClass";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-' . $icon" class="w-4 h-4 shrink-0 opacity-75" />
        @endif
        <span class="truncate">{{ $slot }}</span>
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-dynamic-component :component="'lucide-' . $icon" class="w-4 h-4 shrink-0 opacity-75" />
        @endif
        <span class="truncate">{{ $slot }}</span>
    </button>
@endif
