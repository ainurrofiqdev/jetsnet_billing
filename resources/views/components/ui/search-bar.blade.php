@props([
    'name' => 'q',
    'value' => '',
    'placeholder' => 'Cari...',
    'size' => 'md',
    'clearable' => true,
])

@php
    $sizes = [
        'sm' => 'py-1.5 pl-9 pr-8 text-xs',
        'md' => 'py-2 pl-9 pr-9 text-sm',
    ];

    $inputSizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<div
    x-data="{ query: @js((string) $value) }"
    {{ $attributes->only('class')->merge(['class' => 'relative w-full']) }}
>
    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
        <x-lucide-search class="w-4 h-4" />
    </span>

    <input
        x-ref="input"
        x-model="query"
        type="text"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->except('class')->merge([
            'class' => "w-full rounded-lg border border-slate-300 bg-white text-slate-900 placeholder:text-slate-400 shadow-xs transition-all focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 $inputSizeClass",
        ]) }}
    />

    @if ($clearable)
        <button
            type="button"
            x-show="query.length > 0"
            x-cloak
            @click="query = ''; $refs.input.focus(); $dispatch('search-cleared')"
            title="Bersihkan pencarian"
            class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
        >
            <x-lucide-x class="w-4 h-4" />
        </button>
    @endif
</div>
