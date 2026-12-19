@props([
    'type' => 'spinner',
    'text' => 'Memuat data...',
    'rows' => 5,
])

@if ($type === 'skeleton-cards')
    <div {{ $attributes->merge(['class' => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-pulse']) }}>
        @for ($i = 0; $i < 4; $i++)
            <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card">
                <div class="flex items-start justify-between">
                    <div class="space-y-3 flex-1">
                        <div class="h-3 w-24 rounded bg-slate-200"></div>
                        <div class="h-7 w-32 rounded bg-slate-200"></div>
                    </div>
                    <div class="h-11 w-11 rounded-xl bg-slate-200"></div>
                </div>
                <div class="mt-4 h-3 w-36 rounded bg-slate-100"></div>
            </div>
        @endfor
    </div>
@elseif ($type === 'skeleton-table')
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-white border border-slate-200 shadow-card overflow-hidden animate-pulse']) }}>
        <div class="border-b border-slate-200 px-5 py-4 flex items-center justify-between gap-4">
            <div class="h-8 w-56 rounded-lg bg-slate-200"></div>
            <div class="h-8 w-28 rounded-lg bg-slate-200"></div>
        </div>
        <div class="divide-y divide-slate-100">
            @for ($i = 0; $i < $rows; $i++)
                <div class="px-5 py-4 flex items-center gap-4">
                    <div class="h-4 w-24 rounded bg-slate-200"></div>
                    <div class="h-4 flex-1 rounded bg-slate-200"></div>
                    <div class="h-4 w-28 rounded bg-slate-100"></div>
                    <div class="h-6 w-20 rounded-full bg-slate-200"></div>
                    <div class="h-4 w-16 rounded bg-slate-100"></div>
                </div>
            @endfor
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-10 px-4 text-center']) }}>
        <x-lucide-loader-circle class="w-7 h-7 animate-spin text-navy-900" />
        @if ($text)
            <p class="mt-3 text-sm font-medium text-slate-600">{{ $text }}</p>
        @endif
    </div>
@endif
