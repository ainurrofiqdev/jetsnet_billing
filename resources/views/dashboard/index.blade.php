@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard Admin'],
    ]" />
@endsection

@section('content')
    <div
        x-data="dashboardPage(@js($periods))"
        class="space-y-6"
    >
        {{-- Header & Filter Periode --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                    Dashboard Admin
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Ringkasan performa pelanggan, pendapatan tagihan, dan kondisi jaringan <span class="font-medium text-slate-700" x-text="currentPeriod.label"></span>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Filter Periode --}}
                <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white p-1 shadow-xs">
                    <button
                        type="button"
                        @click="setPeriod('bulan_ini')"
                        :class="periodKey === 'bulan_ini' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                    >
                        Bulan Ini
                    </button>
                    <button
                        type="button"
                        @click="setPeriod('6_bulan')"
                        :class="periodKey === '6_bulan' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                    >
                        6 Bulan
                    </button>
                    <button
                        type="button"
                        @click="setPeriod('12_bulan')"
                        :class="periodKey === '12_bulan' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                    >
                        12 Bulan
                    </button>
                </div>

                {{-- Dropdown Rentang Tanggal --}}
                <x-ui.dropdown align="right" width="w-56">
                    <x-slot:trigger>
                        <x-ui.button variant="outline" size="sm" icon="calendar">
                            <span x-text="selectedDateRange"></span>
                            <x-lucide-chevron-down class="w-3.5 h-3.5 ml-1 text-slate-400" />
                        </x-ui.button>
                    </x-slot:trigger>

                    <x-ui.dropdown-item icon="calendar" @click="selectedDateRange = '01–16 Des 2026'; setPeriod('bulan_ini')">
                        01–16 Des 2026 (Berjalan)
                    </x-ui.dropdown-item>
                    <x-ui.dropdown-item icon="calendar" @click="selectedDateRange = 'Jul–Des 2026'; setPeriod('6_bulan')">
                        Jul–Des 2026 (Semester II)
                    </x-ui.dropdown-item>
                    <x-ui.dropdown-item icon="calendar" @click="selectedDateRange = 'Jan–Des 2026'; setPeriod('12_bulan')">
                        Jan–Des 2026 (Tahunan)
                    </x-ui.dropdown-item>
                </x-ui.dropdown>
            </div>
        </div>

        {{-- 6 Kartu Statistik Utama --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Total Pelanggan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-navy-50 text-navy-900">
                        <x-lucide-users class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.total_customers"></p>
                <p class="mt-1 text-[11px] text-emerald-600 font-medium">Terdaftar di MySQL</p>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Pelanggan Aktif</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-lucide-user-check class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.active_customers"></p>
                <p class="mt-1 text-[11px] text-slate-500">Layanan berjalan</p>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Pelanggan Suspend</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600">
                        <x-lucide-wifi-off class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.suspended_customers"></p>
                <p class="mt-1 text-[11px] text-red-600 font-medium">Status isolir</p>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Total Langganan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                        <x-lucide-wifi class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.total_subscriptions"></p>
                <p class="mt-1 text-[11px] text-slate-500">Multi-layanan</p>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Pendapatan</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-lucide-banknote class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.monthly_revenue"></p>
                <p class="mt-1 text-[11px] text-emerald-600 font-medium">Terverifikasi</p>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-500">Belum Dibayar</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <x-lucide-receipt class="w-4 h-4" />
                    </span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900" x-text="currentPeriod.stats.unpaid_invoices"></p>
                <p class="mt-1 text-[11px] text-amber-600 font-medium">Piutang berjalan</p>
            </div>
        </div>

        {{-- Grafik Utama: Pendapatan & Pertumbuhan Pelanggan --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 p-5 shadow-card">
                <div class="flex items-center justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Pendapatan Bulanan</h2>
                        <p class="text-xs text-slate-500">Tren pemasukan terverifikasi berdasarkan periode terpilih.</p>
                    </div>
                    <x-ui.badge variant="success" dot>MySQL 8</x-ui.badge>
                </div>
                <div id="chart-revenue" class="min-h-[270px]"></div>
            </div>

            <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card">
                <div class="flex items-center justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Pertumbuhan Pelanggan</h2>
                        <p class="text-xs text-slate-500">Akumulasi pelanggan aktif.</p>
                    </div>
                    <x-ui.badge variant="navy">Aktif</x-ui.badge>
                </div>
                <div id="chart-customers" class="min-h-[270px]"></div>
            </div>
        </div>

        {{-- Grafik Perbandingan Pembayaran vs Tagihan & Ringkasan Operasional --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 p-5 shadow-card">
                <div class="flex items-center justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Perbandingan Pembayaran &amp; Tagihan</h2>
                        <p class="text-xs text-slate-500">Total tagihan diterbitkan dibandingkan pembayaran yang sudah diterima.</p>
                    </div>
                    <x-ui.button variant="outline" size="sm" :href="route('reports.index')">
                        Lihat Laporan
                    </x-ui.button>
                </div>
                <div id="chart-comparison" class="min-h-[270px]"></div>
            </div>

            {{-- Ringkasan Operasional --}}
            <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900">Ringkasan Operasional</h2>
                        <x-ui.badge variant="info" dot>Live DB</x-ui.badge>
                    </div>

                    {{-- Status Jaringan --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                                <x-lucide-router class="w-4 h-4 text-navy-900" />
                                Status Jaringan ({{ $networkSummary['total'] }} Perangkat)
                            </span>
                            <a href="{{ route('network.index') }}" class="text-xs font-medium text-brand-600 hover:underline">
                                Detail
                            </a>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-lg bg-white border border-slate-200 py-2 px-1">
                                <p class="text-sm font-bold text-emerald-600">{{ $networkSummary['online'] }}</p>
                                <p class="text-[11px] text-slate-500">Online</p>
                            </div>
                            <div class="rounded-lg bg-white border border-slate-200 py-2 px-1">
                                <p class="text-sm font-bold text-amber-600">{{ $networkSummary['trouble'] }}</p>
                                <p class="text-[11px] text-slate-500">Bermasalah</p>
                            </div>
                            <div class="rounded-lg bg-white border border-slate-200 py-2 px-1">
                                <p class="text-sm font-bold text-red-600">{{ $networkSummary['offline'] }}</p>
                                <p class="text-[11px] text-slate-500">Offline</p>
                            </div>
                        </div>
                    </div>

                    {{-- Tiket Gangguan --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 flex items-center gap-1.5">
                                <x-lucide-ticket class="w-4 h-4 text-navy-900" />
                                Tiket Gangguan
                            </span>
                            <a href="{{ route('tickets.index') }}" class="text-xs font-medium text-brand-600 hover:underline">
                                Kelola Tiket
                            </a>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between text-xs">
                            <span class="text-slate-600">Total Tiket Bulan Ini</span>
                            <span class="font-semibold text-slate-900">{{ $ticketSummary['total'] }} tiket</span>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-xs">
                            <span class="text-slate-600">Tiket Belum Selesai</span>
                            <x-ui.badge variant="warning" size="sm">{{ $ticketSummary['open'] }} tiket</x-ui.badge>
                        </div>
                    </div>

                    {{-- Aktivitas Pembayaran Terbaru --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold text-slate-700">Pembayaran Terbaru</span>
                            <a href="{{ route('payments.index') }}" class="text-xs font-medium text-brand-600 hover:underline">
                                Lihat Semua
                            </a>
                        </div>
                        <div class="space-y-2">
                            @forelse ($recentPayments as $pay)
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/50 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800 truncate">{{ $pay['customer_name'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $pay['method'] }}</p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-semibold text-slate-900">Rp {{ number_format($pay['amount'], 0, ',', '.') }}</p>
                                        <span class="text-[10px] font-medium {{ $pay['status'] === 'Terverifikasi' ? 'text-emerald-600' : ($pay['status'] === 'Ditolak' ? 'text-red-600' : 'text-amber-600') }}">
                                            {{ $pay['status'] }}
                                        </span>
                                    </div>
                                </div>
                            @empty
                                <p class="py-3 text-center text-xs text-slate-500">Belum ada pembayaran masuk.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3 Tabel Ringkas: Pelanggan Terbaru, Tagihan Terbaru, Aktivitas Terbaru --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Pelanggan Terbaru --}}
            <x-ui.data-table>
                <x-slot:toolbar>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Pelanggan Terbaru</h3>
                            <p class="text-xs text-slate-500">5 pendaftaran pelanggan terakhir.</p>
                        </div>
                        <x-ui.button variant="outline" size="sm" :href="route('customers.index')">
                            Lihat Semua
                        </x-ui.button>
                    </div>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Layanan</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </x-slot:head>

                @forelse ($latestCustomers as $cust)
                    @php
                        $custVariant = match ($cust['status']) {
                            'Aktif' => 'success',
                            'Suspend', 'Isolir' => 'danger',
                            'Pending' => 'warning',
                            default => 'neutral',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $cust['id']) }}" class="font-semibold text-slate-900 hover:text-brand-600">
                                {{ $cust['name'] }}
                            </a>
                            <p class="text-xs text-slate-500">{{ $cust['id'] }} &bull; {{ $cust['phone'] }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                            {{ $cust['subscription_count'] }} Langganan
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <x-ui.badge :variant="$custVariant" dot>{{ $cust['status'] }}</x-ui.badge>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada pelanggan terdaftar.</td></tr>
                @endforelse
            </x-ui.data-table>

            {{-- Tagihan Terbaru --}}
            <x-ui.data-table>
                <x-slot:toolbar>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">Tagihan Terbaru</h3>
                            <p class="text-xs text-slate-500">5 invoice terakhir diterbitkan.</p>
                        </div>
                        <x-ui.button variant="outline" size="sm" :href="route('billing.index')">
                            Lihat Semua
                        </x-ui.button>
                    </div>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </x-slot:head>

                @forelse ($latestInvoices as $inv)
                    @php
                        $invVariant = match ($inv['status']) {
                            'Lunas' => 'success',
                            'Terlambat' => 'danger',
                            'Menunggu Verifikasi' => 'warning',
                            'Belum Dibayar' => 'info',
                            default => 'neutral',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <a href="{{ route('billing.show', $inv['invoice_number']) }}" class="font-semibold text-navy-900 hover:text-brand-600">
                                {{ $inv['invoice_number'] }}
                            </a>
                            <p class="text-xs text-slate-500">{{ $inv['customer_name'] }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold text-slate-900 whitespace-nowrap">
                            Rp {{ number_format($inv['total'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <x-ui.badge :variant="$invVariant" dot>{{ $inv['status'] }}</x-ui.badge>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-xs text-slate-500">Belum ada tagihan diterbitkan.</td></tr>
                @endforelse
            </x-ui.data-table>
        </div>

        {{-- Aktivitas Terbaru --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Aktivitas Terbaru</h3>
                        <p class="text-xs text-slate-500">Log operasional terbaru dari admin, collector, teknisi, dan NOC.</p>
                    </div>
                    <x-ui.button variant="outline" size="sm" :href="route('reports.index')">
                        Lihat Semua
                    </x-ui.button>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Pengguna</th>
                    <th class="px-5 py-3">Modul</th>
                    <th class="px-5 py-3">Aktivitas</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </x-slot:head>

            @forelse ($recentActivities as $act)
                @php
                    $actVariant = match ($act['status']) {
                        'Sukses' => 'success',
                        'Bahaya' => 'danger',
                        'Menunggu' => 'warning',
                        default => 'info',
                    };
                @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $act['time'] }}</td>
                    <td class="px-5 py-3 text-xs font-semibold text-slate-800 whitespace-nowrap">{{ $act['actor'] }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <x-ui.badge variant="navy" size="sm">{{ $act['module'] }}</x-ui.badge>
                    </td>
                    <td class="px-5 py-3 text-xs text-slate-700">{{ $act['description'] }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <x-ui.badge :variant="$actVariant" dot>{{ $act['status'] }}</x-ui.badge>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-slate-500">Belum ada aktivitas tercatat.</td></tr>
            @endforelse
        </x-ui.data-table>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('dashboardPage', (periods) => ({
                    periods,
                    periodKey: '6_bulan',
                    selectedDateRange: 'Jul–Des 2026',
                    charts: {},

                    get currentPeriod() {
                        return this.periods[this.periodKey] || this.periods.bulan_ini;
                    },

                    init() {
                        this.$nextTick(() => {
                            this.renderCharts();
                        });
                    },

                    setPeriod(key) {
                        this.periodKey = key;
                        if (key === 'bulan_ini') this.selectedDateRange = '01–16 Des 2026';
                        if (key === '6_bulan') this.selectedDateRange = 'Jul–Des 2026';
                        if (key === '12_bulan') this.selectedDateRange = 'Jan–Des 2026';
                        this.updateCharts();
                    },

                    renderCharts() {
                        if (!window.ApexCharts) return;
                        const p = this.currentPeriod;

                        this.charts.revenue = new window.ApexCharts(document.querySelector('#chart-revenue'), {
                            chart: { type: 'area', height: 270, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                            series: [{ name: 'Pendapatan', data: p.revenue }],
                            xaxis: { categories: p.categories, axisBorder: { show: false }, axisTicks: { show: false } },
                            yaxis: {
                                labels: {
                                    formatter: (val) => 'Rp ' + Math.round(val / 1000000) + ' Jt',
                                },
                            },
                            colors: ['#1d4ed8'],
                            fill: {
                                type: 'gradient',
                                gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.03, stops: [0, 95, 100] },
                            },
                            stroke: { curve: 'smooth', width: 2.5 },
                            dataLabels: { enabled: false },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                            tooltip: {
                                y: { formatter: (val) => window.formatRupiah(val) },
                            },
                        });
                        this.charts.revenue.render();

                        this.charts.customers = new window.ApexCharts(document.querySelector('#chart-customers'), {
                            chart: { type: 'bar', height: 270, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                            series: [{ name: 'Pelanggan Aktif', data: p.customer_growth }],
                            xaxis: { categories: p.categories, axisBorder: { show: false }, axisTicks: { show: false } },
                            colors: ['#0b1b33'],
                            plotOptions: { bar: { borderRadius: 6, columnWidth: '48%' } },
                            dataLabels: { enabled: false },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                            tooltip: {
                                y: { formatter: (val) => val.toLocaleString('id-ID') + ' pelanggan' },
                            },
                        });
                        this.charts.customers.render();

                        this.charts.comparison = new window.ApexCharts(document.querySelector('#chart-comparison'), {
                            chart: { type: 'bar', height: 270, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                            series: [
                                { name: 'Total Tagihan', data: p.billed },
                                { name: 'Pembayaran Masuk', data: p.paid },
                            ],
                            xaxis: { categories: p.categories, axisBorder: { show: false }, axisTicks: { show: false } },
                            yaxis: {
                                labels: {
                                    formatter: (val) => 'Rp ' + Math.round(val / 1000000) + ' Jt',
                                },
                            },
                            colors: ['#94a3b8', '#16a34a'],
                            plotOptions: { bar: { borderRadius: 5, columnWidth: '55%' } },
                            dataLabels: { enabled: false },
                            legend: { position: 'top', horizontalAlign: 'right' },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                            tooltip: {
                                y: { formatter: (val) => window.formatRupiah(val) },
                            },
                        });
                        this.charts.comparison.render();
                    },

                    updateCharts() {
                        const p = this.currentPeriod;
                        if (this.charts.revenue) {
                            this.charts.revenue.updateOptions({ xaxis: { categories: p.categories } });
                            this.charts.revenue.updateSeries([{ name: 'Pendapatan', data: p.revenue }]);
                        }
                        if (this.charts.customers) {
                            this.charts.customers.updateOptions({ xaxis: { categories: p.categories } });
                            this.charts.customers.updateSeries([{ name: 'Pelanggan Aktif', data: p.customer_growth }]);
                        }
                        if (this.charts.comparison) {
                            this.charts.comparison.updateOptions({ xaxis: { categories: p.categories } });
                            this.charts.comparison.updateSeries([
                                { name: 'Total Tagihan', data: p.billed },
                                { name: 'Pembayaran Masuk', data: p.paid },
                            ]);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
