@props([
    'totalExpr' => 'filteredItems.length',
    'pageVar' => 'page',
    'perPageVar' => 'perPage',
    'totalPagesExpr' => 'totalPages',
])

<div
    x-show="{{ $totalExpr }} > 0"
    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
>
    <p class="text-xs text-slate-600">
        Menampilkan
        <span class="font-semibold text-slate-900" x-text="(({{ $pageVar }} - 1) * {{ $perPageVar }}) + 1"></span>–<span
            class="font-semibold text-slate-900"
            x-text="Math.min({{ $pageVar }} * {{ $perPageVar }}, {{ $totalExpr }})"
        ></span>
        dari
        <span class="font-semibold text-slate-900" x-text="{{ $totalExpr }}"></span>
        data
    </p>

    <nav x-show="{{ $totalPagesExpr }} > 1" aria-label="Navigasi halaman" class="inline-flex items-center gap-1">
        <button
            type="button"
            @click="if ({{ $pageVar }} > 1) {{ $pageVar }}--"
            :disabled="{{ $pageVar }} <= 1"
            class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
            <x-lucide-chevron-left class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Sebelumnya</span>
        </button>

        <template x-for="p in Array.from({ length: {{ $totalPagesExpr }} }, (_, i) => i + 1)" :key="p">
            <button
                type="button"
                @click="{{ $pageVar }} = p"
                :class="{{ $pageVar }} === p
                    ? 'bg-navy-900 text-white border-navy-900 font-semibold shadow-xs'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium'"
                class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border px-2.5 text-xs transition-colors cursor-pointer"
                x-text="p"
            ></button>
        </template>

        <button
            type="button"
            @click="if ({{ $pageVar }} < {{ $totalPagesExpr }}) {{ $pageVar }}++"
            :disabled="{{ $pageVar }} >= {{ $totalPagesExpr }}"
            class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
            <span class="hidden sm:inline">Berikutnya</span>
            <x-lucide-chevron-right class="w-3.5 h-3.5" />
        </button>
    </nav>
</div>
