@extends('layouts.app')

@section('title', 'MikroTik — Status Pelanggan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'Status Pelanggan'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikCustomerStatusPage(@js($statuses), @js($routers))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Status Pelanggan MikroTik</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau sesi PPPoE aktif, alamat IP, MAC perangkat, profile berjalan, serta aksi putus sesi.
                </p>
            </div>
            <x-ui.button variant="outline" size="sm" icon="refresh-cw" @click="notify('info', 'Sesi Disegarkan', 'Daftar sesi aktif PPPoE diperbarui (simulasi).')">
                Refresh Sesi Aktif
            </x-ui.button>
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Online</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600" x-text="items.filter(i => i.status === 'Online').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Profile Isolir</p>
                <p class="mt-1 text-2xl font-bold text-amber-600" x-text="items.filter(i => i.status === 'Isolir').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Offline</p>
                <p class="mt-1 text-2xl font-bold text-red-600" x-text="items.filter(i => i.status === 'Offline').length"></p>
            </div>
        </div>

        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari pelanggan, PPPoE, IP, MAC..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="routerFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Router</option>
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                        <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status</option>
                            <option value="Online">Online</option>
                            <option value="Isolir">Isolir</option>
                            <option value="Offline">Offline</option>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> sesi</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Pelanggan &amp; PPPoE</th>
                    <th class="px-5 py-3.5">Router &amp; Profile</th>
                    <th class="px-5 py-3.5">IP &amp; MAC</th>
                    <th class="px-5 py-3.5">Uptime &amp; Trafik</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="s in paginatedItems" :key="s.pppoe">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5">
                        <a :href="'/customers/' + s.customer_id" class="font-semibold text-slate-900 hover:text-brand-600" x-text="s.customer_name"></a>
                        <p class="font-mono text-xs text-navy-900" x-text="s.pppoe"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="text-xs font-semibold text-slate-800" x-text="s.router"></p>
                        <p class="font-mono text-[11px] text-slate-500" x-text="s.profile"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs">
                        <p class="text-slate-900" x-text="s.ip_address"></p>
                        <p class="text-[11px] text-slate-500" x-text="s.mac_address"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                        <p class="text-slate-800" x-text="s.uptime"></p>
                        <p class="text-[11px] text-slate-500" x-text="s.rx_tx"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="{
                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20': s.status === 'Online',
                                'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20': s.status === 'Isolir',
                                'bg-red-50 text-red-700 ring-1 ring-red-600/20': s.status === 'Offline',
                            }"
                            x-text="s.status"
                        ></span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" @click="pingUser(s)" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-50 cursor-pointer">Ping</button>
                            <button
                                type="button"
                                x-show="s.status !== 'Offline'"
                                @click="confirmKick(s)"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer"
                            >
                                Putus Sesi
                            </button>
                        </div>
                    </td>
                </tr>
            </template>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        <x-ui.modal name="kick-session" title="Putus Sesi PPPoE" maxWidth="sm">
            <p class="text-sm text-slate-600">Putuskan sesi aktif <strong class="font-mono text-slate-900" x-text="kickTarget?.pppoe"></strong> agar router melakukan dial ulang?</p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'kick-session')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="power" @click="doKick()">Ya, Putus Sesi</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikCustomerStatusPage', (items, routers) => ({
                    items,
                    routers,
                    search: '',
                    routerFilter: '',
                    statusFilter: '',
                    page: 1,
                    perPage: 6,
                    kickTarget: null,

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(s => {
                            const matchQ = !q || s.customer_name.toLowerCase().includes(q) || s.pppoe.toLowerCase().includes(q) || s.ip_address.toLowerCase().includes(q) || s.mac_address.toLowerCase().includes(q);
                            const matchR = !this.routerFilter || s.router === this.routerFilter;
                            const matchS = !this.statusFilter || s.status === this.statusFilter;
                            return matchQ && matchR && matchS;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const st = (this.page - 1) * this.perPage; return this.filteredItems.slice(st, st + this.perPage); },

                    pingUser(s) {
                        if (s.status === 'Offline') {
                            window.notify('danger', 'Ping Timeout', `${s.pppoe} sedang offline.`);
                        } else {
                            window.notify('success', 'Ping Berhasil', `${s.ip_address} (${s.pppoe}) merespons 3 ms.`);
                        }
                    },

                    confirmKick(s) { this.kickTarget = s; this.$dispatch('open-modal', 'kick-session'); },

                    doKick() {
                        if (this.kickTarget) {
                            this.kickTarget.status = 'Offline';
                            this.kickTarget.ip_address = '-';
                            this.kickTarget.uptime = '-';
                            window.notify('warning', 'Sesi Diputus', `Sesi ${this.kickTarget.pppoe} diputus (simulasi).`);
                        }
                        this.$dispatch('close-modal', 'kick-session');
                    },
                }));
            });
        </script>
    @endpush
@endsection
