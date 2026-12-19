@props([
    'name',
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'md',
    'closeable' => true,
])

@php
    $maxWidths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ];

    $maxWidthClass = $maxWidths[$maxWidth] ?? $maxWidths['md'];
@endphp

<div
    x-data="{ open: false }"
    @open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    @close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}') open = false"
    @keydown.escape.window="if (open && {{ $closeable ? 'true' : 'false' }}) open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @if ($closeable) @click="open = false" @endif
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"
    ></div>

    {{-- Dialog Panel --}}
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            @click.stop
            class="relative w-full {{ $maxWidthClass }} rounded-2xl bg-white border border-slate-200 shadow-xl overflow-hidden"
        >
            @if ($title || $closeable)
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                    <div>
                        @if ($title)
                            <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                        @endif
                        @if ($subtitle)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
                        @endif
                    </div>

                    @if ($closeable)
                        <button
                            type="button"
                            @click="open = false"
                            aria-label="Tutup modal"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-colors cursor-pointer"
                        >
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    @endif
                </div>
            @endif

            <div class="px-5 py-4 text-sm text-slate-600">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-5 py-3.5">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
