@props([
    'tabs' => [],
    'default' => null,
    'variant' => 'underline',
])

@php
    $initialTab = $default ?? ($tabs[0]['id'] ?? '');
@endphp

<div x-data="{ activeTab: @js($initialTab) }" {{ $attributes }}>
    @if ($variant === 'pills')
        <div class="inline-flex flex-wrap items-center gap-1.5 rounded-xl bg-slate-100 p-1">
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    @click="activeTab = '{{ $tab['id'] }}'"
                    :class="activeTab === '{{ $tab['id'] }}'
                        ? 'bg-white text-navy-900 shadow-xs'
                        : 'text-slate-600 hover:text-slate-900'"
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs sm:text-sm font-medium transition-all cursor-pointer"
                >
                    @if (!empty($tab['icon']))
                        <x-dynamic-component :component="'lucide-' . $tab['icon']" class="w-4 h-4 shrink-0" />
                    @endif
                    <span>{{ $tab['label'] }}</span>
                    @if (isset($tab['badge']))
                        <span
                            :class="activeTab === '{{ $tab['id'] }}' ? 'bg-navy-50 text-navy-900' : 'bg-slate-200/80 text-slate-600'"
                            class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        >
                            {{ $tab['badge'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    @else
        <div class="border-b border-slate-200 overflow-x-auto">
            <nav class="-mb-px flex items-center gap-6" aria-label="Tabs">
                @foreach ($tabs as $tab)
                    <button
                        type="button"
                        @click="activeTab = '{{ $tab['id'] }}'"
                        :class="activeTab === '{{ $tab['id'] }}'
                            ? 'border-navy-900 text-navy-900'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700'"
                        class="inline-flex items-center gap-2 border-b-2 py-3 text-sm font-medium whitespace-nowrap transition-colors cursor-pointer"
                    >
                        @if (!empty($tab['icon']))
                            <x-dynamic-component :component="'lucide-' . $tab['icon']" class="w-4 h-4 shrink-0" />
                        @endif
                        <span>{{ $tab['label'] }}</span>
                        @if (isset($tab['badge']))
                            <span
                                :class="activeTab === '{{ $tab['id'] }}' ? 'bg-navy-50 text-navy-900' : 'bg-slate-100 text-slate-600'"
                                class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                            >
                                {{ $tab['badge'] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </nav>
        </div>
    @endif

    <div class="mt-4">
        {{ $slot }}
    </div>
</div>
