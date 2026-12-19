@props([
    'variant' => 'neutral',
    'size' => 'md',
    'dot' => false,
])

@php
    $variants = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
        'danger' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
        'info' => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20',
        'neutral' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
        'navy' => 'bg-navy-50 text-navy-900 ring-1 ring-inset ring-navy-900/15',
    ];

    $dotColors = [
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'info' => 'bg-blue-500',
        'neutral' => 'bg-slate-500',
        'navy' => 'bg-navy-900',
    ];

    $sizes = [
        'sm' => 'px-2 py-0.5 text-[11px]',
        'md' => 'px-2.5 py-0.5 text-xs',
    ];

    $variantClass = $variants[$variant] ?? $variants['neutral'];
    $dotClass = $dotColors[$variant] ?? $dotColors['neutral'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-medium whitespace-nowrap $variantClass $sizeClass"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }} shrink-0"></span>
    @endif
    {{ $slot }}
</span>
