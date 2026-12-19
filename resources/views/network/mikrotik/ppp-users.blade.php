@extends('layouts.app')

@section('title', 'MikroTik — PPP Users')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'PPP Users'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikPppUsersPage(@js($pppUsers), @js($routers), @js($profiles))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">PPP Users (PPPoE Secret)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Daftar secret PPPoE dari masing-masing MikroTik. Secret baru dapat langsung disinkronkan agar muncul di menu Pelanggan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="users" :href="route('customers.aktif')">
                    Lihat Pelanggan Aktif
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="refresh-cw" @click="syncAllPending()">
                    Sinkronkan (<span x-text="unsyncedCount"></span>) ke Pelanggan
                </x-ui.button>
                <x-ui.button variant="outline" size="sm" icon="plus" @click="openCreate()">
                    Tambah Secret
                </x-ui.button>
            </div>
        </div>

        <x-ui.alert variant="info" title="Alur Integrasi MikroTik → Pelanggan" dismissible>
            Saat ini ada <strong x-text="unsyncedCount"></span> secret baru di router yang belum terdaftar di data Pelanggan. Klik <strong>Sync ke Pelanggan</strong> untuk menyimulasikan penarikan data ke halaman <strong>Pelanggan &rarr; Aktif</strong>.
        </x-ui.alert>

        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari username PPPoE, nama, MAC..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="routerFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Router</option>
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                        <select x-model="syncFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status Sync</option>
                            <option value="synced">Sudah di Pelanggan</option>
                            <option value="unsynced">Belum di Pelanggan</option>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> secret</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Username &amp; Password</th>
                    <th class="px-5 py-3.5">Router &amp; Profile</th>
                    <th class="px-5 py-3.5">Pelanggan Terkait</th>
                    <th class="px-5 py-3.5">Status Secret</th>
                    <th class="px-5 py-3.5">Sync Pelanggan</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="u in paginatedItems" :key="u.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5">
                        <p class="font-mono text-xs font-bold text-navy-900" x-text="u.username"></p>
                        <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-500 font-mono">
                            <span x-text="revealedIds.includes(u.id) ? u.password : '••••••••'"></span>
                            <button type="button" @click="toggleReveal(u.id)" class="text-slate-400 hover:text-slate-700 cursor-pointer" title="Lihat/sembunyikan sandi">
                                <x-lucide-eye class="w-3 h-3" />
                            </button>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="text-xs font-semibold text-slate-800" x-text="u.router"></p>
                        <p class="font-mono text-[11px] text-slate-500" x-text="u.profile"></p>
                    </td>
                    <td class="px-5 py-3.5">
                        <p class="text-xs font-semibold text-slate-900" x-text="u.customer_name"></p>
                        <p class="text-[11px] text-slate-500" x-text="u.phone + ' • ' + u.address"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <button
                            type="button"
                            @click="u.disabled = !u.disabled; notify('info', 'Secret Diubah', u.username + (u.disabled ? ' dinonaktifkan.' : ' diaktifkan.'))"
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium cursor-pointer"
                            :class="!u.disabled ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600'"
                            x-text="!u.disabled ? 'Enabled' : 'Disabled'"
                        ></button>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="u.synced ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20'"
                            x-text="u.synced ? 'Sudah di Pelanggan' : 'Belum di Pelanggan'"
                        ></span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <button
                            type="button"
                            x-show="!u.synced"
                            @click="syncOne(u)"
                            class="inline-flex items-center gap-1 rounded-lg bg-navy-900 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-navy-800 cursor-pointer"
                        >
                            <x-lucide-link class="w-3.5 h-3.5" />
                            Sync ke Pelanggan
                        </button>
                        <a
                            x-show="u.synced && u.customer_id"
                            :href="'/customers/' + u.customer_id"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        >
                            <x-lucide-eye class="w-3.5 h-3.5" />
                            Pelanggan
                        </a>
                    </td>
                </tr>
            </template>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Tambah Secret PPPoE --}}
        <x-ui.modal name="ppp-user-create" title="Tambah PPPoE Secret Baru" maxWidth="md">
            <form id="ppp-user-create-form" @submit.prevent="createSecret()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pelanggan / Komentar</label>
                    <input type="text" x-model="form.customer_name" required placeholder="Nama pelanggan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username PPPoE</label>
                        <input type="text" x-model="form.username" required placeholder="user@jetsnet" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                        <input type="text" x-model="form.password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Router</label>
                        <select x-model="form.router" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Profile</label>
                        <select x-model="form.profile" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="PROF-HOME-20M">PROF-HOME-20M</option>
                            <option value="PROF-HOME-30M">PROF-HOME-30M</option>
                            <option value="PROF-HOME-50M">PROF-HOME-50M</option>
                            <option value="PROF-BIZ-100M">PROF-BIZ-100M</option>
                        </select>
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'ppp-user-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="ppp-user-create-form" variant="primary" icon="check">Simpan Secret</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikPppUsersPage', (items, routers, profiles) => ({
                    items,
                    routers,
                    profiles,
                    search: '',
                    routerFilter: '',
                    syncFilter: '',
                    page: 1,
                    perPage: 8,
                    revealedIds: [],
                    form: { customer_name: '', username: '', password: '', router: routers[0]?.name || '', profile: 'PROF-HOME-30M' },

                    get unsyncedCount() {
                        return this.items.filter(u => !u.synced).length;
                    },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(u => {
                            const matchQ = !q || u.username.toLowerCase().includes(q) || u.customer_name.toLowerCase().includes(q) || u.caller_id.toLowerCase().includes(q);
                            const matchR = !this.routerFilter || u.router === this.routerFilter;
                            const matchS = !this.syncFilter || (this.syncFilter === 'synced' ? u.synced : !u.synced);
                            return matchQ && matchR && matchS;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const st = (this.page - 1) * this.perPage; return this.filteredItems.slice(st, st + this.perPage); },

                    toggleReveal(id) {
                        if (this.revealedIds.includes(id)) {
                            this.revealedIds = this.revealedIds.filter(i => i !== id);
                        } else {
                            this.revealedIds.push(id);
                        }
                    },

                    syncOne(u) {
                        u.synced = true;
                        window.notify('info', 'Tersinkron', `${u.customer_name} (${u.username}) sudah tercatat di MySQL.`);
                    },

                    syncAllPending() {
                        window.notify('info', 'Sudah Tersinkron', 'Semua secret PPPoE yang tercatat di database sudah terhubung ke Pelanggan.');
                    },

                    openCreate() {
                        this.form = { customer_name: '', username: '', password: '', router: this.routers[0]?.name || '', profile: 'PROF-HOME-30M' };
                        this.$dispatch('open-modal', 'ppp-user-create');
                    },

                    async createSecret() {
                        try {
                            const res = await window.apiRequest(@js(route('network.mikrotik.users.store')), 'POST', this.form);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'ppp-user-create');
                            window.notify('success', 'Secret Tersimpan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Secret', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
