@props([
    'paginator' => null,
])

@if ($paginator && $paginator->total() > 0)
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $startPage = max(1, $currentPage - 2);
        $endPage = min($lastPage, $currentPage + 2);
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-slate-600">
            Menampilkan
            <span class="font-semibold text-slate-900">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-slate-900">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-semibold text-slate-900">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
            data
        </p>

        @if ($paginator->hasPages())
            <nav aria-label="Navigasi halaman" class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-400 cursor-not-allowed select-none">
                        <x-lucide-chevron-left class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        <x-lucide-chevron-left class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline">Sebelumnya</span>
                    </a>
                @endif

                @if ($startPage > 1)
                    <a
                        href="{{ $paginator->url(1) }}"
                        class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        1
                    </a>
                    @if ($startPage > 2)
                        <span class="px-1 text-xs text-slate-400">...</span>
                    @endif
                @endif

                @for ($page = $startPage; $page <= $endPage; $page++)
                    @if ($page === $currentPage)
                        <span
                            aria-current="page"
                            class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg bg-navy-900 px-2.5 text-xs font-semibold text-white shadow-xs"
                        >
                            {{ $page }}
                        </span>
                    @else
                        <a
                            href="{{ $paginator->url($page) }}"
                            class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                        >
                            {{ $page }}
                        </a>
                    @endif
                @endfor

                @if ($endPage < $lastPage)
                    @if ($endPage < $lastPage - 1)
                        <span class="px-1 text-xs text-slate-400">...</span>
                    @endif
                    <a
                        href="{{ $paginator->url($lastPage) }}"
                        class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        {{ $lastPage }}
                    </a>
                @endif

                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        <span class="hidden sm:inline">Berikutnya</span>
                        <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </a>
                @else
                    <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-400 cursor-not-allowed select-none">
                        <span class="hidden sm:inline">Berikutnya</span>
                        <x-lucide-chevron-right class="w-3.5 h-3.5" />
                    </span>
                @endif
            </nav>
        @endif
    </div>
@endif
