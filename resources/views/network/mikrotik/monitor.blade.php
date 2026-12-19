@extends('layouts.app')

@section('title', 'MikroTik — Monitor Router')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'Monitor Router'],
    ]" />
@endsection

@section('content')
    <div
        x-data="mikrotikMonitorPage(@js($routers), @js($monitorData), @js(request('router')))"
        @jetsnet-theme-changed.window="renderTrafficChart()"
        class="space-y-5"
    >
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Monitor Router</h1>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                    Pemantauan identitas perangkat, resource sistem, trafik interface, dan status PPP pengguna.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('network.mikrotik.routers') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <x-lucide-server class="w-4 h-4 text-slate-500" />
                    Kelola Router
                </a>
                <button
                    type="button"
                    x-show="routers.length > 0"
                    @click="refreshTelemetry(true)"
                    :disabled="refreshing"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-60 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer"
                >
                    <x-lucide-refresh-cw class="w-4 h-4" ::class="refreshing ? 'animate-spin' : ''" />
                    <span x-text="refreshing ? 'Memperbarui...' : 'Refresh'"></span>
                </button>
            </div>
        </div>

        {{-- Empty State jika belum ada Router --}}
        <template x-if="routers.length === 0">
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-card">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                    <x-lucide-router class="w-6 h-6" />
                </div>
                <h2 class="mt-3 text-base font-semibold text-slate-900">Belum Ada Perangkat Router untuk Dimonitor</h2>
                <p class="mt-1 text-xs text-slate-500 max-w-md mx-auto">
                    Tambahkan router MikroTik terlebih dahulu pada halaman Router agar metrik perangkat dan daftar interface dapat dipantau.
                </p>
                <a
                    href="{{ route('network.mikrotik.routers') }}"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2 text-xs font-semibold text-white"
                >
                    <x-lucide-plus class="w-4 h-4" />
                    Buka Menu Router
                </a>
            </div>
        </template>

        {{-- Konten Utama Monitor (Saat ada router) --}}
        <template x-if="routers.length > 0">
            <div class="space-y-5">
                {{-- Card 1: Monitor Perangkat Selector --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-brand-600">
                                <x-lucide-network class="w-4 h-4" />
                            </div>
                            <h2 class="text-sm font-bold text-slate-900">Monitor Perangkat</h2>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                x-model="autoRefresh"
                                class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 cursor-pointer"
                            />
                            <span>Auto-refresh 10 detik</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Perangkat Mikrotik <span class="text-rose-500">*</span>
                        </label>
                        <select
                            x-model="selectedRouterName"
                            @change="onRouterChange()"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        >
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name + ' (' + r.host + ':' + r.api_port + ' — ' + r.location + ')'"></option>
                            </template>
                        </select>
                        <p class="mt-2 inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                            <x-lucide-info class="w-3.5 h-3.5 text-slate-400" />
                            <span>
                                Data CPU &amp; Traffic diperbarui otomatis setiap 10 detik.
                                <span x-show="lastUpdated" x-text="'Pembaruan terakhir: ' + lastUpdated" class="font-medium text-slate-700"></span>
                            </span>
                        </p>
                    </div>
                </div>

                {{-- Baris 3 Stat Card PPP Users --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-card">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total PPP Users</p>
                            <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="currentRouter?.ppp_users_count ?? 0"></p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-50 text-brand-600">
                            <x-lucide-users class="w-5 h-5" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-card">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Online</p>
                            <p class="mt-1.5 text-2xl font-bold text-emerald-600" x-text="currentRouter?.active_sessions ?? 0"></p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                            <x-lucide-user-check class="w-5 h-5" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-card">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Offline</p>
                            <p class="mt-1.5 text-2xl font-bold text-rose-600" x-text="currentRouter?.offline_sessions ?? 0"></p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-rose-600">
                            <x-lucide-user-x class="w-5 h-5" />
                        </div>
                    </div>
                </div>

                {{-- Grid 2 Kolom: Kiri (Identitas & Sistem), Kanan (Trafik & Status Interface) --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Kolom Kiri (4/12) --}}
                    <div class="lg:col-span-4 space-y-5">
                        {{-- Card Identitas Router --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-brand-600">
                                    <x-lucide-router class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Identitas Router</p>
                                    <p class="truncate text-sm font-bold text-slate-900" x-text="currentRouter?.name || '-'"></p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-xs">
                                <span
                                    class="inline-flex items-center gap-1.5 font-semibold"
                                    :class="currentRouter?.status === 'Terhubung' ? 'text-emerald-600' : 'text-rose-600'"
                                >
                                    <span class="h-2 w-2 rounded-full" :class="currentRouter?.status === 'Terhubung' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                    <span x-text="currentRouter?.status === 'Terhubung' ? 'Online' : 'Offline'"></span>
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-600" x-text="currentRouter?.uptime || 'Menunggu koneksi API'"></span>
                            </div>
                        </div>

                        {{-- Card Sistem Perangkat --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card space-y-5">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-brand-600">
                                    <x-lucide-cpu class="w-4 h-4" />
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">Sistem Perangkat</h3>
                            </div>

                            {{-- CPU LOAD --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-wider text-slate-500">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-brand-600">
                                            <x-lucide-gauge class="w-3.5 h-3.5" />
                                        </span>
                                        CPU Load
                                    </span>
                                    <span class="font-bold text-slate-900" x-text="(currentRouter?.cpu_load ?? 0) + '%'"></span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-brand-600 transition-all duration-300"
                                        :style="`width: ${Math.min(100, Number(currentRouter?.cpu_load ?? 0))}%`"
                                    ></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400">
                                    <span x-text="(currentPayload?.cpu_cores ?? 4) + ' cores'"></span>
                                    <span x-text="(currentRouter?.cpu_load ?? 0) < 40 ? 'Low usage' : ((currentRouter?.cpu_load ?? 0) < 75 ? 'Normal usage' : 'High usage')"></span>
                                </div>
                            </div>

                            {{-- MEMORY --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-wider text-slate-500">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-brand-600">
                                            <x-lucide-memory-stick class="w-3.5 h-3.5" />
                                        </span>
                                        Memory
                                    </span>
                                    <span class="font-bold text-slate-900" x-text="(currentRouter?.memory_usage ?? 0) + '%'"></span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-brand-600 transition-all duration-300"
                                        :style="`width: ${Math.min(100, Number(currentRouter?.memory_usage ?? 0))}%`"
                                    ></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400">
                                    <span x-text="(currentPayload?.memory_used_mb ?? 0) + ' MB used'"></span>
                                    <span x-text="((currentPayload?.memory_total_mb ?? 1024) / 1024).toFixed(1) + ' GB total'"></span>
                                </div>
                            </div>

                            {{-- STORAGE --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-wider text-slate-500">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-brand-600">
                                            <x-lucide-hard-drive class="w-3.5 h-3.5" />
                                        </span>
                                        Storage
                                    </span>
                                    <span class="font-bold text-slate-900" x-text="(currentPayload?.storage_percent ?? 0) + '%'"></span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-brand-600 transition-all duration-300"
                                        :style="`width: ${Math.min(100, Number(currentPayload?.storage_percent ?? 0))}%`"
                                    ></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400">
                                    <span x-text="(currentPayload?.storage_used_mb ?? 0) + ' MB used'"></span>
                                    <span x-text="(currentPayload?.storage_total_mb ?? 128) + ' MB total'"></span>
                                </div>
                            </div>

                            {{-- VERSION --}}
                            <div class="flex items-center justify-between border-t border-slate-200 pt-3.5 text-xs">
                                <span class="inline-flex items-center gap-2 font-semibold uppercase tracking-wider text-slate-500">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-brand-600">
                                        <x-lucide-git-branch class="w-3.5 h-3.5" />
                                    </span>
                                    Version
                                </span>
                                <div class="text-right">
                                    <p class="font-bold text-slate-900" x-text="currentRouter?.ros_version || '-'"></p>
                                    <p class="text-[11px] text-slate-400">(RouterOS)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan (8/12) --}}
                    <div class="lg:col-span-8 space-y-5">
                        {{-- Card Trafik Realtime --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-card space-y-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <x-lucide-activity class="w-4 h-4" />
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900">Trafik Realtime</h3>
                                </div>

                                <select
                                    x-model="selectedInterface"
                                    @change="renderTrafficChart()"
                                    aria-label="Pilih interface router"
                                    class="w-full sm:w-52 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-medium text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none"
                                >
                                    <template x-for="iface in (currentPayload?.interfaces || [])" :key="iface.name">
                                        <option :value="iface.name" x-text="iface.name"></option>
                                    </template>
                                </select>
                            </div>

                            {{-- 2 Kartu RX & TX --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                            <x-lucide-arrow-down class="w-4 h-4" />
                                        </div>
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">RX</span>
                                    </div>
                                    <p class="text-lg font-bold text-emerald-600">
                                        <span x-text="activeInterfaceRx.toFixed(2)"></span>
                                        <span class="text-[11px] font-semibold">MBPS</span>
                                    </p>
                                </div>

                                <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-500">
                                            <x-lucide-arrow-up class="w-4 h-4" />
                                        </div>
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">TX</span>
                                    </div>
                                    <p class="text-lg font-bold text-amber-500">
                                        <span x-text="activeInterfaceTx.toFixed(2)"></span>
                                        <span class="text-[11px] font-semibold">MBPS</span>
                                    </p>
                                </div>
                            </div>

                            {{-- Grafik Trafik --}}
                            <div id="mikrotik-traffic-chart" class="min-h-[240px]"></div>

                            {{-- Bar Total Bandwidth --}}
                            <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs">
                                <span class="inline-flex items-center gap-2 font-bold uppercase tracking-wider text-slate-500">
                                    <x-lucide-arrow-up-down class="w-3.5 h-3.5 text-brand-600" />
                                    Total Bandwidth
                                </span>
                                <span class="font-bold text-brand-600" x-text="(activeInterfaceRx + activeInterfaceTx).toFixed(2) + ' Mbps'"></span>
                            </div>
                        </div>

                        {{-- Card Status Interface --}}
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-card overflow-hidden">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 px-5 py-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-brand-600">
                                        <x-lucide-network class="w-4 h-4" />
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900">Status Interface</h3>
                                </div>

                                <div class="flex items-center gap-2.5">
                                    <div class="relative w-full sm:w-52">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                            <x-lucide-search class="w-3.5 h-3.5" />
                                        </span>
                                        <input
                                            type="text"
                                            x-model="ifaceSearch"
                                            placeholder="Cari interface..."
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-1.5 pl-8 pr-3 text-xs text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none"
                                        />
                                    </div>
                                    <span class="shrink-0 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-brand-600" x-text="filteredInterfaces.length + ' Found'"></span>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        <tr>
                                            <th class="px-5 py-3">Name</th>
                                            <th class="px-5 py-3">Type</th>
                                            <th class="px-5 py-3 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-if="displayedInterfaces.length === 0">
                                            <tr>
                                                <td colspan="3" class="px-5 py-8 text-center text-xs text-slate-500">
                                                    Tidak ada interface yang sesuai dengan kata kunci pencarian.
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-for="iface in displayedInterfaces" :key="iface.name">
                                            <tr class="hover:bg-slate-50/70 transition-colors">
                                                <td class="px-5 py-3.5 font-semibold text-slate-900" x-text="iface.name"></td>
                                                <td class="px-5 py-3.5 text-slate-500" x-text="iface.type"></td>
                                                <td class="px-5 py-3.5 text-right">
                                                    <span
                                                        class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider"
                                                        :class="iface.status === 'RUNNING'
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-blue-50 text-brand-600'"
                                                        x-text="iface.status"
                                                    ></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <div
                                x-show="filteredInterfaces.length > 5"
                                class="border-t border-slate-200 px-5 py-3 text-center"
                            >
                                <button
                                    type="button"
                                    @click="showAllInterfaces = !showAllInterfaces"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-brand-600 transition-colors cursor-pointer"
                                >
                                    <span x-text="showAllInterfaces ? 'Tampilkan 5 Interface' : 'Lihat Semua Interface'"></span>
                                    <x-lucide-arrow-left-right class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikMonitorPage', (routers, monitorData, initialRouterCode) => ({
                    routers,
                    monitorData,
                    selectedRouterName: '',
                    selectedInterface: 'ether1',
                    ifaceSearch: '',
                    showAllInterfaces: false,
                    autoRefresh: true,
                    refreshing: false,
                    lastUpdated: '',
                    chartInstance: null,
                    timerId: null,

                    init() {
                        if (this.routers.length === 0) return;

                        const matched = initialRouterCode
                            ? this.routers.find(r => r.id === initialRouterCode || r.name === initialRouterCode)
                            : null;
                        this.selectedRouterName = (matched || this.routers[0]).name;

                        const ifaces = this.currentPayload?.interfaces || [];
                        if (ifaces.length > 0) {
                            this.selectedInterface = ifaces[0].name;
                        }

                        this.$nextTick(() => this.renderTrafficChart());

                        this.timerId = setInterval(() => {
                            if (this.autoRefresh && this.currentRouter) {
                                this.refreshTelemetry(false);
                            }
                        }, 10000);
                    },

                    destroy() {
                        if (this.timerId) clearInterval(this.timerId);
                        if (this.chartInstance) this.chartInstance.destroy();
                    },

                    get currentRouter() {
                        return this.routers.find(r => r.name === this.selectedRouterName) || this.routers[0] || null;
                    },

                    get currentPayload() {
                        return this.monitorData[this.selectedRouterName] || null;
                    },

                    get activeInterfaceObj() {
                        const ifaces = this.currentPayload?.interfaces || [];
                        return ifaces.find(i => i.name === this.selectedInterface) || ifaces[0] || null;
                    },

                    get activeInterfaceRx() {
                        if (this.activeInterfaceObj) return Number(this.activeInterfaceObj.rx_mbps || 0);
                        const rx = this.currentPayload?.rx || [0];
                        return Number(rx[rx.length - 1] || 0);
                    },

                    get activeInterfaceTx() {
                        if (this.activeInterfaceObj) return Number(this.activeInterfaceObj.tx_mbps || 0);
                        const tx = this.currentPayload?.tx || [0];
                        return Number(tx[tx.length - 1] || 0);
                    },

                    get filteredInterfaces() {
                        const q = this.ifaceSearch.trim().toLowerCase();
                        const list = this.currentPayload?.interfaces || [];
                        return list.filter(i => !q || i.name.toLowerCase().includes(q) || i.type.toLowerCase().includes(q));
                    },

                    get displayedInterfaces() {
                        return this.showAllInterfaces ? this.filteredInterfaces : this.filteredInterfaces.slice(0, 5);
                    },

                    onRouterChange() {
                        const ifaces = this.currentPayload?.interfaces || [];
                        if (ifaces.length > 0 && !ifaces.some(i => i.name === this.selectedInterface)) {
                            this.selectedInterface = ifaces[0].name;
                        }
                        this.$nextTick(() => this.renderTrafficChart());
                    },

                    async refreshTelemetry(showToast = false) {
                        if (!this.currentRouter || this.refreshing) return;
                        this.refreshing = true;
                        try {
                            const res = await window.apiRequest(`/network/mikrotik/monitor/${this.currentRouter.id}/telemetry`, 'GET');
                            const idx = this.routers.findIndex(r => r.id === res.router.id);
                            if (idx !== -1) this.routers[idx] = res.router;
                            this.monitorData[res.router.name] = res.telemetry;
                            this.lastUpdated = res.refreshed_at || '';
                            this.renderTrafficChart();
                            if (showToast) {
                                window.notify('success', 'Data Diperbarui', `Telemetri ${res.router.name} disegarkan dari MySQL.`);
                            }
                        } catch (err) {
                            if (showToast) window.notify('error', 'Gagal Memperbarui', err.message);
                        } finally {
                            this.refreshing = false;
                        }
                    },

                    renderTrafficChart() {
                        const el = document.querySelector('#mikrotik-traffic-chart');
                        if (!el || !window.ApexCharts || !this.currentPayload) return;

                        if (this.chartInstance) {
                            this.chartInstance.destroy();
                        }

                        const isDark = document.documentElement.classList.contains('dark');
                        const rxRatio = this.activeInterfaceObj && (this.currentRouter?.rx_mbps || 0) > 0
                            ? this.activeInterfaceObj.rx_mbps / Math.max(0.01, this.currentRouter.rx_mbps)
                            : 1;
                        const txRatio = this.activeInterfaceObj && (this.currentRouter?.tx_mbps || 0) > 0
                            ? this.activeInterfaceObj.tx_mbps / Math.max(0.01, this.currentRouter.tx_mbps)
                            : 1;

                        const rxSeries = (this.currentPayload.rx || [0]).map(v => Number((Number(v) * rxRatio).toFixed(2)));
                        const txSeries = (this.currentPayload.tx || [0]).map(v => Number((Number(v) * txRatio).toFixed(2)));

                        this.chartInstance = new window.ApexCharts(el, {
                            chart: {
                                type: 'area',
                                height: 240,
                                toolbar: { show: false },
                                fontFamily: 'Inter, sans-serif',
                                foreColor: isDark ? '#a1a1aa' : '#64748b',
                                animations: { enabled: false },
                            },
                            series: [
                                { name: 'RX (Download)', data: rxSeries },
                                { name: 'TX (Upload)', data: txSeries },
                            ],
                            colors: ['#10b981', '#f59e0b'],
                            stroke: { curve: 'smooth', width: 2.5 },
                            markers: { size: 3.5, strokeWidth: 0 },
                            fill: {
                                type: 'gradient',
                                gradient: {
                                    opacityFrom: isDark ? 0.25 : 0.22,
                                    opacityTo: 0.02,
                                },
                            },
                            dataLabels: { enabled: false },
                            xaxis: {
                                categories: this.currentPayload.timestamps || ['00:00'],
                                axisBorder: { show: false },
                                axisTicks: { show: false },
                            },
                            yaxis: {
                                min: 0,
                                labels: {
                                    formatter: val => `${Number(val).toFixed(2)} M`,
                                },
                            },
                            grid: {
                                borderColor: isDark ? '#27272a' : '#e2e8f0',
                                strokeDashArray: 4,
                            },
                            tooltip: {
                                theme: isDark ? 'dark' : 'light',
                                y: {
                                    formatter: val => `${Number(val).toFixed(2)} Mbps`,
                                },
                            },
                            legend: { position: 'top', horizontalAlign: 'right' },
                        });

                        this.chartInstance.render();
                    },
                }));
            });
        </script>
    @endpush
@endsection
