@props([
    'align' => 'right',
    'width' => 'w-48',
])

@php
    $alignments = [
        'left' => 'left-0 origin-top-left',
        'right' => 'right-0 origin-top-right',
    ];

    $widths = [
        'w-40' => 'w-40',
        'w-44' => 'w-44',
        'w-48' => 'w-48',
        'w-56' => 'w-56',
        'w-64' => 'w-64',
        'w-72' => 'w-72',
        'w-80' => 'w-80',
    ];

    $alignClass = $alignments[$align] ?? $alignments['right'];
    $widthClass = $widths[$width] ?? $widths['w-48'];
@endphp

<div
    x-data="{ open: false }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
    {{ $attributes->merge(['class' => 'relative inline-block text-left']) }}
>
    <div @click="open = !open" class="inline-flex">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click="if ($event.target.closest('button, a')) open = false"
        class="absolute z-40 mt-2 {{ $widthClass }} {{ $alignClass }} rounded-xl bg-white border border-slate-200 shadow-dropdown py-1.5 focus:outline-none"
    >
        {{ $slot }}
    </div>
</div>
