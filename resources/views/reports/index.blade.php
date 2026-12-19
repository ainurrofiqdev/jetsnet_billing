@extends('layouts.app')

@section('title', 'Laporan Manajemen ISP')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Laporan'],
    ]" />
@endsection

@section('content')
    <div x-data="reportsPage(@js($reports))" class="space-y-6">
        {{-- Header --}}
        <div class="no-print flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Manajemen ISP</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih salah satu dari 9 jenis laporan operasional dan keuangan untuk melihat statistik, grafik, serta ekspor dokumen.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="eye" @click="$dispatch('open-modal', 'report-preview')">
                    Preview
                </x-ui.button>
                <x-ui.button variant="outline" size="sm" icon="file-down" @click="simulateExport('PDF')">
                    Export PDF
                </x-ui.button>
                <x-ui.button variant="outline" size="sm" icon="file-spreadsheet" @click="simulateExport('Excel')">
                    Export Excel
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="printer" onclick="window.print()">
                    Cetak Laporan
                </x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Pemilih 9 Jenis Laporan --}}
            <aside class="no-print lg:col-span-1">
                <div class="rounded-xl bg-white border border-slate-200 p-3 shadow-card space-y-1">
                    <p class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        9 Jenis Laporan
                    </p>
                    <template x-for="(rep, key) in reports" :key="key">
                        <button
                            type="button"
                            @click="selectReport(key)"
                            :class="activeKey === key
                                ? 'bg-navy-900 text-white font-semibold'
                                : 'text-slate-700 hover:bg-slate-50 font-medium'"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs sm:text-sm transition-colors cursor-pointer"
                        >
                            <span x-text="rep.title"></span>
                            <x-lucide-chevron-right class="w-3.5 h-3.5 opacity-60 shrink-0" />
                        </button>
                    </template>
                </div>
            </aside>

            {{-- Konten Laporan Terpilih --}}
            <div class="lg:col-span-3 space-y-5">
                {{-- Filter Tanggal & Kategori --}}
                <div class="no-print rounded-xl bg-white border border-slate-200 p-4 shadow-card flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Tanggal Mulai</label>
                        <input type="date" x-model="dateFrom" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs sm:text-sm" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Tanggal Akhir</label>
                        <input type="date" x-model="dateTo" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs sm:text-sm" />
                    </div>
                    <div class="flex-1 min-w-[180px]">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Cari di Tabel Laporan</label>
                        <input type="text" x-model="tableSearch" placeholder="Filter isi baris laporan..." class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs sm:text-sm" />
                    </div>
                    <x-ui.button variant="primary" size="sm" icon="filter" @click="notify('info', 'Filter Diterapkan', `${current.title} periode ${dateFrom} s.d. ${dateTo}.`)">
                        Terapkan
                    </x-ui.button>
                </div>

                {{-- Judul Laporan untuk Layar & Print --}}
                <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900" x-text="current.title"></h2>
                            <p class="text-xs text-slate-500" x-text="current.subtitle + ' (Periode ' + dateFrom + ' s.d. ' + dateTo + ')'"></p>
                        </div>
                        <x-ui.badge variant="navy">Data Simulasi</x-ui.badge>
                    </div>

                    {{-- 4 Ringkasan Statistik --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                        <template x-for="(st, i) in current.stats" :key="i">
                            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                                <p class="text-[11px] font-medium text-slate-500" x-text="st.label"></p>
                                <p class="mt-1 text-lg font-bold text-navy-950" x-text="st.value"></p>
                            </div>
                        </template>
                    </div>

                    {{-- Grafik Laporan --}}
                    <div id="report-chart" class="min-h-[250px]"></div>
                </div>

                {{-- Tabel Laporan --}}
                <x-ui.data-table>
                    <x-slot:head>
                        <tr>
                            <template x-for="(col, cIdx) in current.columns" :key="cIdx">
                                <th class="px-5 py-3.5" x-text="col"></th>
                            </template>
                        </tr>
                    </x-slot:head>

                    <template x-for="(row, rIdx) in filteredRows" :key="rIdx">
                        <tr class="hover:bg-slate-50/70">
                            <template x-for="(cell, cellIdx) in row" :key="cellIdx">
                                <td class="px-5 py-3 text-xs text-slate-800 whitespace-nowrap" :class="cellIdx === 0 ? 'font-semibold text-navy-900' : ''" x-text="cell"></td>
                            </template>
                        </tr>
                    </template>

                    <tr x-show="filteredRows.length === 0" x-cloak>
                        <td :colspan="current.columns.length" class="p-6 text-center text-xs text-slate-500">
                            Tidak ada baris data laporan yang cocok dengan pencarian.
                        </td>
                    </tr>
                </x-ui.data-table>
            </div>
        </div>

        {{-- Modal Preview Laporan --}}
        <x-ui.modal name="report-preview" title="Pratinjau Dokumen Laporan" maxWidth="2xl">
            <div class="space-y-4">
                <div class="border-b border-slate-200 pb-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-navy-900">PT JetsNet Nusantara</p>
                        <p class="text-xs text-slate-500" x-text="current.title + ' • ' + dateFrom + ' s.d. ' + dateTo"></p>
                    </div>
                    <span class="text-xs font-medium text-slate-500">Dicetak: 16 Des 2026</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    <template x-for="(st, i) in current.stats" :key="i">
                        <div class="rounded-lg border border-slate-200 p-2.5">
                            <p class="text-slate-500" x-text="st.label"></p>
                            <p class="font-bold text-slate-900 mt-0.5" x-text="st.value"></p>
                        </div>
                    </template>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 font-semibold text-slate-600">
                            <tr>
                                <template x-for="(col, idx) in current.columns" :key="idx">
                                    <th class="px-3 py-2 text-left" x-text="col"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, rIdx) in filteredRows" :key="rIdx">
                                <tr>
                                    <template x-for="(cell, cIdx) in row" :key="cIdx">
                                        <td class="px-3 py-2 text-slate-800" x-text="cell"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'report-preview')">Tutup</x-ui.button>
                <x-ui.button variant="primary" icon="printer" onclick="window.print()">Cetak Sekarang</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('reportsPage', (reports) => ({
                    reports,
                    activeKey: 'pendapatan',
                    dateFrom: '2026-12-01',
                    dateTo: '2026-12-16',
                    tableSearch: '',
                    chartInstance: null,

                    get current() {
                        return this.reports[this.activeKey];
                    },

                    get filteredRows() {
                        const q = this.tableSearch.trim().toLowerCase();
                        if (!q) return this.current.rows;
                        return this.current.rows.filter(row => row.some(cell => String(cell).toLowerCase().includes(q)));
                    },

                    init() {
                        this.$nextTick(() => this.renderChart());
                    },

                    selectReport(key) {
                        this.activeKey = key;
                        this.tableSearch = '';
                        this.renderChart();
                    },

                    renderChart() {
                        if (!window.ApexCharts) return;
                        const el = document.querySelector('#report-chart');
                        if (!el) return;
                        if (this.chartInstance) {
                            this.chartInstance.destroy();
                        }
                        const c = this.current.chart;
                        this.chartInstance = new window.ApexCharts(el, {
                            chart: { type: c.type || 'bar', height: 250, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                            series: [{ name: c.label, data: c.data }],
                            xaxis: { categories: c.categories, axisBorder: { show: false } },
                            colors: [c.type === 'area' ? '#1d4ed8' : '#0b1b33'],
                            plotOptions: { bar: { borderRadius: 6, columnWidth: '45%' } },
                            stroke: { curve: 'smooth', width: 2.5 },
                            dataLabels: { enabled: false },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                        });
                        this.chartInstance.render();
                    },

                    simulateExport(format) {
                        window.notify('success', `Export ${format} Disimulasikan`, `Berkas ${this.current.title} (${format}) siap diunduh setelah integrasi backend.`);
                    },
                }));
            });
        </script>
    @endpush
@endsection
