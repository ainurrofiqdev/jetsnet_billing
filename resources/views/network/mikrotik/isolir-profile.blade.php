@extends('layouts.app')

@section('title', 'MikroTik — Profile Isolir')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'Profile Isolir'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikIsolirPage(@js($profiles), @js($routers))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Profile Isolir MikroTik</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Konfigurasi profile PPPoE dan redirect halaman pemberitahuan untuk pelanggan yang sedang terisolir.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="eye" @click="$dispatch('open-modal', 'isolir-preview')">
                    Preview Halaman Isolir
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" @click="openCreate()">
                    Tambah Profile Isolir
                </x-ui.button>
            </div>
        </div>

        <x-ui.data-table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Router</th>
                    <th class="px-5 py-3.5">Nama Profile</th>
                    <th class="px-5 py-3.5">IP &amp; Pool Isolir</th>
                    <th class="px-5 py-3.5">Rate Limit &amp; Address List</th>
                    <th class="px-5 py-3.5">Pengguna Terkena</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="p in items" :key="p.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 font-semibold text-slate-900" x-text="p.router"></td>
                    <td class="px-5 py-3.5">
                        <p class="font-mono text-xs font-bold text-red-700" x-text="p.profile_name"></p>
                        <p class="text-[11px] text-slate-500" x-text="p.redirect_url"></p>
                    </td>
                    <td class="px-5 py-3.5 font-mono text-xs">
                        <p class="text-slate-800" x-text="p.local_address"></p>
                        <p class="text-slate-500" x-text="p.remote_pool"></p>
                    </td>
                    <td class="px-5 py-3.5 font-mono text-xs">
                        <p class="text-slate-800" x-text="p.rate_limit"></p>
                        <p class="text-slate-500" x-text="p.address_list"></p>
                    </td>
                    <td class="px-5 py-3.5 text-xs font-semibold text-slate-800" x-text="p.affected_users + ' pelanggan'"></td>
                    <td class="px-5 py-3.5">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="p.status === 'Aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                            x-text="p.status"
                        ></span>
                    </td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" @click="notify('success', 'Sinkronisasi Profile', p.profile_name + ' dikirim ke ' + p.router + ' (simulasi).')" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-50 cursor-pointer">
                                Push ke Router
                            </button>
                            <button type="button" @click="openEdit(p)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer">
                                <x-lucide-pencil class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </td>
                </tr>
            </template>
        </x-ui.data-table>

        {{-- Modal Tambah / Edit Profile Isolir --}}
        <x-ui.modal name="isolir-form" title="Konfigurasi Profile Isolir" maxWidth="lg">
            <form id="isolir-form-el" @submit.prevent="save()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Router MikroTik</label>
                        <select x-model="form.router" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Profile di MikroTik</label>
                        <input type="text" x-model="form.profile_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Local Address</label>
                        <input type="text" x-model="form.local_address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Remote Pool</label>
                        <input type="text" x-model="form.remote_pool" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Rate Limit</label>
                        <input type="text" x-model="form.rate_limit" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Address List Firewall</label>
                        <input type="text" x-model="form.address_list" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">URL Halaman Redirect Isolir</label>
                        <input type="text" x-model="form.redirect_url" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'isolir-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="isolir-form-el" variant="primary" icon="check">Simpan Profile</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Preview Halaman Isolir Pelanggan --}}
        <x-ui.modal name="isolir-preview" title="Pratinjau Halaman Pemberitahuan Isolir" maxWidth="md">
            <div class="rounded-2xl border border-red-200 bg-slate-50 p-6 text-center space-y-3">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <x-lucide-wifi-off class="w-6 h-6" />
                </div>
                <h3 class="text-base font-bold text-slate-900">Layanan Internet Anda Sedang Terisolir</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Yth. Pelanggan <strong>JetsNet ISP</strong>, layanan internet Anda dinonaktifkan sementara karena melewati batas waktu pembayaran tagihan bulan berjalan.
                </p>
                <div class="rounded-xl bg-white border border-slate-200 p-3 text-xs text-slate-700">
                    <p>Silakan lakukan pembayaran atau hubungi Customer Service / Collector resmi kami di <strong>(021) 8910-8800</strong> agar layanan segera aktif kembali.</p>
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'isolir-preview')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikIsolirPage', (items, routers) => ({
                    items,
                    routers,
                    editingId: null,
                    form: { router: routers[0]?.name || '', profile_name: 'ISOLIR-JETSNET', local_address: '172.20.10.1', remote_pool: 'pool-isolir', rate_limit: '128k/128k', address_list: 'JETSNET_ISOLIR', redirect_url: 'http://isolir.jetsnet.id', status: 'Aktif' },

                    openCreate() {
                        this.editingId = null;
                        this.form = { router: this.routers[0]?.name || '', profile_name: 'ISOLIR-JETSNET', local_address: '172.20.50.1', remote_pool: 'pool-isolir', rate_limit: '128k/128k', address_list: 'JETSNET_ISOLIR', redirect_url: 'http://isolir.jetsnet.id', status: 'Aktif' };
                        this.$dispatch('open-modal', 'isolir-form');
                    },

                    openEdit(p) {
                        this.editingId = p.id;
                        this.form = { ...p };
                        this.$dispatch('open-modal', 'isolir-form');
                    },

                    async save() {
                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/network/mikrotik/isolir/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(i => i.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Profile Isolir Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('network.mikrotik.isolir.store')), 'POST', this.form);
                                this.items.push(res.item);
                                window.notify('success', 'Profile Isolir Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'isolir-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Profile Isolir', err.message);
                        }
                    },
                        this.$dispatch('close-modal', 'isolir-form');
                    },
                }));
            });
        </script>
    @endpush
@endsection
