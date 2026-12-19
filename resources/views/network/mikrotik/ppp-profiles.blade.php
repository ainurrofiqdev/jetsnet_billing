@extends('layouts.app')

@section('title', 'MikroTik — PPP Profiles')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'PPP Profiles'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikPppProfilesPage(@js($profiles), @js($routers), @js($packages))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">PPP Profiles MikroTik</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pemetaan PPP Profile di router MikroTik dengan paket layanan internet dan batas kecepatan (Rate Limit).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="download" @click="notify('success', 'Profile Ditarik', 'Daftar PPP Profile dari router berhasil disinkronkan (simulasi).')">
                    Tarik dari MikroTik
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" @click="openCreate()">
                    Tambah Profile
                </x-ui.button>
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
                            <input type="text" x-model="search" placeholder="Cari nama profile atau paket..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="routerFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Router</option>
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> profile</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Nama Profile</th>
                    <th class="px-5 py-3.5">Router</th>
                    <th class="px-5 py-3.5">Local &amp; Remote Pool</th>
                    <th class="px-5 py-3.5">Rate Limit</th>
                    <th class="px-5 py-3.5">Paket Billing Terhubung</th>
                    <th class="px-5 py-3.5">Pengguna</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="p in filteredItems" :key="p.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-navy-900" x-text="p.name"></td>
                    <td class="px-5 py-3.5 text-xs font-medium text-slate-800" x-text="p.router"></td>
                    <td class="px-5 py-3.5 font-mono text-xs">
                        <p class="text-slate-800" x-text="p.local_address"></p>
                        <p class="text-slate-500" x-text="p.remote_address"></p>
                    </td>
                    <td class="px-5 py-3.5 font-mono text-xs font-semibold text-brand-700" x-text="p.rate_limit"></td>
                    <td class="px-5 py-3.5 text-xs text-slate-700" x-text="p.mapped_package"></td>
                    <td class="px-5 py-3.5 text-xs font-semibold text-slate-800" x-text="p.user_count + ' user'"></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <button type="button" @click="openEdit(p)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-pencil class="w-3.5 h-3.5" /></button>
                    </td>
                </tr>
            </template>
        </x-ui.data-table>

        <x-ui.modal name="ppp-profile-form" title="Formulir PPP Profile" maxWidth="lg">
            <form id="ppp-profile-form-el" @submit.prevent="save()" class="space-y-4">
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
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Profile</label>
                        <input type="text" x-model="form.name" required placeholder="PROF-HOME-40M" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Local Address</label>
                        <input type="text" x-model="form.local_address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Remote Pool</label>
                        <input type="text" x-model="form.remote_address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Rate Limit (rx/tx)</label>
                        <input type="text" x-model="form.rate_limit" placeholder="20M/40M" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Hubungkan ke Paket Internet</label>
                    <select x-model="form.mapped_package" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <template x-for="pkg in packages" :key="pkg.id">
                            <option :value="pkg.name" x-text="pkg.name"></option>
                        </template>
                    </select>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'ppp-profile-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="ppp-profile-form-el" variant="primary" icon="check">Simpan Profile</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikPppProfilesPage', (items, routers, packages) => ({
                    items,
                    routers,
                    packages,
                    search: '',
                    routerFilter: '',
                    editingId: null,
                    form: { router: routers[0]?.name || '', name: '', local_address: '100.64.10.1', remote_address: 'pool-pppoe', rate_limit: '15M/30M', mapped_package: packages[0]?.name || '' },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(p => (!q || p.name.toLowerCase().includes(q) || p.mapped_package.toLowerCase().includes(q)) && (!this.routerFilter || p.router === this.routerFilter));
                    },

                    openCreate() {
                        this.editingId = null;
                        this.form = { router: this.routers[0]?.name || '', name: '', local_address: '100.64.10.1', remote_address: 'pool-pppoe', rate_limit: '15M/30M', mapped_package: this.packages[0]?.name || '' };
                        this.$dispatch('open-modal', 'ppp-profile-form');
                    },

                    openEdit(p) {
                        this.editingId = p.id;
                        this.form = { ...p };
                        this.$dispatch('open-modal', 'ppp-profile-form');
                    },

                    async save() {
                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/network/mikrotik/profiles/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(i => i.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Profile Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('network.mikrotik.profiles.store')), 'POST', this.form);
                                this.items.push(res.item);
                                window.notify('success', 'Profile Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'ppp-profile-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan PPP Profile', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
