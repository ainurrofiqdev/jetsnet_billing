@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $selectId = $id ?? ($name ? str_replace(['[', ']'], ['-', ''], $name) : 'select-' . uniqid());
    $hasError = filled($error);
    $stateClass = $hasError
        ? 'border-red-300 focus:border-red-500 focus:ring-red-500/20'
        : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/20';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if ($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-red-500 ml-0.5">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <select
            id="{{ $selectId }}"
            @if ($name) name="{{ $name }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => "w-full appearance-none rounded-lg border bg-white pl-3 pr-9 py-2 text-sm text-slate-900 shadow-xs transition-all focus:outline-none focus:ring-2 disabled:bg-slate-50 disabled:text-slate-500 disabled:cursor-not-allowed $stateClass",
            ]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif

            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>
                    {{ $optionLabel }}
                </option>
            @endforeach

            {{ $slot }}
        </select>

        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
            <x-lucide-chevron-down class="w-4 h-4" />
        </span>
    </div>

    @if ($hasError)
        <p class="mt-1.5 text-xs text-red-600 flex items-center gap-1">
            <x-lucide-alert-circle class="w-3.5 h-3.5 shrink-0" />
            <span>{{ $error }}</span>
        </p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
