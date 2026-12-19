@extends('layouts.app')

@section('title', 'MikroTik — Status ARP')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'Status ARP'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikArpPage(@js($arpEntries), @js($routers))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Status ARP MikroTik</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Daftar tabel IP &amp; MAC Address yang terbaca pada interface masing-masing router.
                </p>
            </div>
            <x-ui.button variant="outline" size="sm" icon="refresh-cw" @click="notify('success', 'Tabel ARP Disegarkan', 'Data tabel ARP dari router dimuat ulang (simulasi).')">
                Refresh Tabel ARP
            </x-ui.button>
        </div>

        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari IP, MAC, interface, catatan..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="routerFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Router</option>
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                        <select x-model="typeFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Tipe</option>
                            <option value="Static">Static</option>
                            <option value="Dynamic">Dynamic</option>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> entri ARP</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">IP Address</th>
                    <th class="px-5 py-3.5">MAC Address</th>
                    <th class="px-5 py-3.5">Interface &amp; Router</th>
                    <th class="px-5 py-3.5">Tipe</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Keterangan</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="a in paginatedItems" :key="a.ip_address + a.router">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 font-mono text-xs font-semibold text-navy-900" x-text="a.ip_address"></td>
                    <td class="px-5 py-3.5 font-mono text-xs text-slate-700" x-text="a.mac_address"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="font-mono text-xs text-slate-800" x-text="a.interface"></p>
                        <p class="text-[11px] text-slate-500" x-text="a.router"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <x-ui.badge variant="navy" size="sm"><span x-text="a.type"></span></x-ui.badge>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="a.status === 'Complete' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'"
                            x-text="a.status"
                        ></span>
                    </td>
                    <td class="px-5 py-3.5 text-xs text-slate-600" x-text="a.comment"></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <button
                            type="button"
                            x-show="a.type === 'Dynamic' && a.status === 'Complete'"
                            @click="a.type = 'Static'; notify('success', 'ARP Dijadikan Static', a.ip_address + ' dikunci sebagai ARP Static.')"
                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                        >
                            Make Static
                        </button>
                    </td>
                </tr>
            </template>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikArpPage', (items, routers) => ({
                    items,
                    routers,
                    search: '',
                    routerFilter: '',
                    typeFilter: '',
                    page: 1,
                    perPage: 6,

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(a => {
                            const matchQ = !q || a.ip_address.toLowerCase().includes(q) || a.mac_address.toLowerCase().includes(q) || a.interface.toLowerCase().includes(q) || a.comment.toLowerCase().includes(q);
                            const matchR = !this.routerFilter || a.router === this.routerFilter;
                            const matchT = !this.typeFilter || a.type === this.typeFilter;
                            return matchQ && matchR && matchT;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const st = (this.page - 1) * this.perPage; return this.filteredItems.slice(st, st + this.perPage); },
                }));
            });
        </script>
    @endpush
@endsection
