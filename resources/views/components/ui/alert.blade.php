@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $styles = [
        'info' => [
            'box' => 'bg-blue-50/80 border-blue-200 text-blue-900',
            'icon' => 'text-blue-600',
            'iconName' => 'info',
        ],
        'success' => [
            'box' => 'bg-emerald-50/80 border-emerald-200 text-emerald-900',
            'icon' => 'text-emerald-600',
            'iconName' => 'check-circle-2',
        ],
        'warning' => [
            'box' => 'bg-amber-50/80 border-amber-200 text-amber-900',
            'icon' => 'text-amber-600',
            'iconName' => 'alert-triangle',
        ],
        'danger' => [
            'box' => 'bg-red-50/80 border-red-200 text-red-900',
            'icon' => 'text-red-600',
            'iconName' => 'alert-circle',
        ],
    ];

    $style = $styles[$variant] ?? $styles['info'];
@endphp

<div
    x-data="{ shown: true }"
    x-show="shown"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border p-4 text-sm {$style['box']}"]) }}
    role="alert"
>
    <x-dynamic-component :component="'lucide-' . $style['iconName']" class="w-5 h-5 shrink-0 mt-0.5 {{ $style['icon'] }}" />

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold leading-snug">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5 text-xs sm:text-sm opacity-90' : '' }}">
            {{ $slot }}
        </div>
    </div>

    @if ($dismissible)
        <button
            type="button"
            @click="shown = false"
            aria-label="Tutup peringatan"
            class="rounded-md p-1 opacity-60 hover:opacity-100 transition-opacity cursor-pointer shrink-0"
        >
            <x-lucide-x class="w-4 h-4" />
        </button>
    @endif
</div>
