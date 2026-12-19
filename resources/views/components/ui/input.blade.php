@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'placeholder' => null,
    'value' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
    'icon' => null,
    'prefix' => null,
    'suffix' => null,
])

@php
    $inputId = $id ?? ($name ? str_replace(['[', ']'], ['-', ''], $name) : 'input-' . uniqid());
    $hasError = filled($error);
    $wrapperStateClass = $hasError
        ? 'border-red-300 focus-within:border-red-500 focus-within:ring-red-500/20'
        : 'border-slate-300 focus-within:border-brand-500 focus-within:ring-brand-500/20';
    $bgStateClass = $disabled ? 'bg-slate-50 text-slate-500 cursor-not-allowed' : 'bg-white';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700 mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-red-500 ml-0.5">*</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center rounded-lg border shadow-xs transition-all focus-within:ring-2 {{ $wrapperStateClass }} {{ $bgStateClass }}">
        @if ($prefix)
            <span class="inline-flex items-center px-3 py-2 text-sm text-slate-500 bg-slate-50 border-r border-slate-200 rounded-l-lg select-none shrink-0">
                {{ $prefix }}
            </span>
        @endif

        @if ($icon)
            <span class="pl-3 text-slate-400 pointer-events-none flex items-center shrink-0">
                <x-dynamic-component :component="'lucide-' . $icon" class="w-4 h-4" />
            </span>
        @endif

        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            @if ($name) name="{{ $name }}" @endif
            @if (!is_null($value)) value="{{ $value }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            {{ $attributes->except('class')->merge([
                'class' => 'w-full bg-transparent px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none disabled:cursor-not-allowed disabled:text-slate-500',
            ]) }}
        />

        @if ($suffix)
            <span class="inline-flex items-center px-3 py-2 text-sm text-slate-500 bg-slate-50 border-l border-slate-200 rounded-r-lg select-none shrink-0">
                {{ $suffix }}
            </span>
        @endif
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
