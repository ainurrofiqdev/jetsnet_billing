@extends('layouts.app')

@section('title', 'Manajemen Paket Internet')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Paket Internet'],
    ]" />
@endsection

@section('content')
    <div x-data="packagesPage(@js($packages))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Paket Internet</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Bandingkan kecepatan bandwidth, harga bulanan, dan status paket layanan internet JetsNet.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-xs">
                    <button
                        type="button"
                        @click="viewMode = 'cards'"
                        :class="viewMode === 'cards' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                    >
                        <x-lucide-layout-grid class="w-3.5 h-3.5" />
                        Kartu
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'table'"
                        :class="viewMode === 'table' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                    >
                        <x-lucide-list class="w-3.5 h-3.5" />
                        Tabel
                    </button>
                </div>

                <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                    Tambah Paket
                </x-ui.button>
            </div>
        </div>

        {{-- Filter & Pencarian --}}
        <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-center">
                <div class="relative w-full sm:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-lucide-search class="w-4 h-4" />
                    </span>
                    <input
                        type="text"
                        x-model="search"
                        placeholder="Cari nama paket atau profile MikroTik..."
                        class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    />
                </div>

                <select
                    x-model="statusFilter"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                >
                    <option value="">Semua Status</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>

            <p class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> paket
            </p>
        </div>

        {{-- Tampilan Kartu Paket --}}
        <div x-show="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <template x-for="pkg in filteredItems" :key="pkg.id">
                <div class="rounded-2xl bg-white border border-slate-200 p-5 shadow-card flex flex-col justify-between hover:border-navy-200 transition-colors">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="font-mono text-[11px] font-semibold text-slate-400" x-text="pkg.id"></span>
                                <h3 class="text-base font-bold text-slate-900" x-text="pkg.name"></h3>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="pkg.status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/15'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="pkg.status === 'Aktif' ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                <span x-text="pkg.status"></span>
                            </span>
                        </div>

                        <div class="mt-4 flex items-baseline gap-1">
                            <span class="text-2xl font-bold text-navy-900" x-text="window.formatRupiah(pkg.price)"></span>
                            <span class="text-xs text-slate-500">/ bulan</span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2">
                                <p class="text-[11px] text-slate-500">Download</p>
                                <p class="text-sm font-bold text-slate-900" x-text="pkg.download_mbps + ' Mbps'"></p>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-3 py-2">
                                <p class="text-[11px] text-slate-500">Upload</p>
                                <p class="text-sm font-bold text-slate-900" x-text="pkg.upload_mbps + ' Mbps'"></p>
                            </div>
                        </div>

                        <p class="mt-3.5 text-xs text-slate-600 leading-relaxed" x-text="pkg.description"></p>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">
                            <strong class="text-slate-800" x-text="pkg.active_subscribers"></strong> pengguna
                        </span>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="toggleStatus(pkg)"
                                :title="pkg.status === 'Aktif' ? 'Nonaktifkan Paket' : 'Aktifkan Paket'"
                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                x-text="pkg.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'"
                            ></button>
                            <button
                                type="button"
                                @click="openDetail(pkg)"
                                title="Detail Paket"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                <x-lucide-eye class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="openEdit(pkg)"
                                title="Edit Paket"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                <x-lucide-pencil class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="confirmDelete(pkg)"
                                title="Hapus Paket"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-red-600 hover:bg-red-50 cursor-pointer"
                            >
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Tampilan Tabel Paket --}}
        <div x-show="viewMode === 'table'" x-cloak>
            <x-ui.data-table>
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Nama Paket</th>
                        <th class="px-5 py-3.5">Download</th>
                        <th class="px-5 py-3.5">Upload</th>
                        <th class="px-5 py-3.5">Harga Bulanan</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                <template x-for="pkg in filteredItems" :key="pkg.id">
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <p class="font-semibold text-slate-900" x-text="pkg.name"></p>
                            <p class="font-mono text-[11px] text-slate-500" x-text="pkg.mikrotik_profile"></p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-800" x-text="pkg.download_mbps + ' Mbps'"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-800" x-text="pkg.upload_mbps + ' Mbps'"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-navy-900" x-text="window.formatRupiah(pkg.price)"></td>
                        <td class="px-5 py-3.5 max-w-xs text-xs text-slate-600" x-text="pkg.description"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="pkg.status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/15'"
                            >
                                <span x-text="pkg.status"></span>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" @click="toggleStatus(pkg)" class="rounded-lg border border-slate-200 px-2 py-1 text-xs hover:bg-slate-50 cursor-pointer" x-text="pkg.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                <button type="button" @click="openDetail(pkg)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-eye class="w-3.5 h-3.5" /></button>
                                <button type="button" @click="openEdit(pkg)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-pencil class="w-3.5 h-3.5" /></button>
                                <button type="button" @click="confirmDelete(pkg)" class="rounded-lg border border-slate-200 p-1.5 text-red-600 hover:bg-red-50 cursor-pointer"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                            </div>
                        </td>
                    </tr>
                </template>
            </x-ui.data-table>
        </div>

        <div x-show="filteredItems.length === 0" x-cloak>
            <x-ui.empty-state
                icon="package"
                title="Paket internet tidak ditemukan"
                description="Coba ubah kata kunci pencarian atau pilih filter status lainnya."
            />
        </div>

        {{-- Modal Tambah / Edit Paket --}}
        <x-ui.modal name="package-form" title="Formulir Paket Internet" maxWidth="lg">
            <form id="package-modal-form" @submit.prevent="savePackage()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Paket <span class="text-red-500">*</span></label>
                        <input type="text" x-model="form.name" placeholder="Contoh: Home Fiber 40 Mbps" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Harga Bulanan (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" x-model.number="form.price" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.price" x-text="errors.price" class="mt-1 text-xs text-red-600"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Download (Mbps)</label>
                        <input type="number" x-model.number="form.download_mbps" min="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Upload (Mbps)</label>
                        <input type="number" x-model.number="form.upload_mbps" min="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                        <select x-model="form.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Profile MikroTik</label>
                    <input type="text" x-model="form.mikrotik_profile" placeholder="PROF-HOME-40M" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Paket</label>
                    <textarea rows="2" x-model="form.description" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </form>

            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'package-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="package-modal-form" variant="primary" icon="check">Simpan Paket</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail Paket --}}
        <x-ui.modal name="package-detail" title="Detail Paket Internet" maxWidth="md">
            <template x-if="detailItem">
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs text-slate-500" x-text="detailItem.id"></span>
                        <span class="font-semibold text-navy-900" x-text="window.formatRupiah(detailItem.price) + ' / bulan'"></span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900" x-text="detailItem.name"></h3>
                    <p class="text-slate-600" x-text="detailItem.description"></p>
                    <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3.5 border border-slate-200 text-xs">
                        <div>
                            <p class="text-slate-500">Kecepatan</p>
                            <p class="font-semibold text-slate-900 mt-0.5" x-text="detailItem.download_mbps + ' Mbps ↓ / ' + detailItem.upload_mbps + ' Mbps ↑'"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Profile PPPoE</p>
                            <p class="font-mono font-semibold text-slate-900 mt-0.5" x-text="detailItem.mikrotik_profile"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Pengguna Aktif</p>
                            <p class="font-semibold text-slate-900 mt-0.5" x-text="detailItem.active_subscribers + ' langganan'"></p>
                        </div>
                        <div>
                            <p class="text-slate-500">Status</p>
                            <p class="font-semibold text-slate-900 mt-0.5" x-text="detailItem.status"></p>
                        </div>
                    </div>
                </div>
            </template>

            <x-slot:footer>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'package-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Konfirmasi Hapus --}}
        <x-ui.modal name="package-delete" title="Hapus Paket Internet" maxWidth="sm">
            <p class="text-sm text-slate-600">
                Yakin ingin menghapus paket <strong class="text-slate-900" x-text="deletingItem?.name"></strong>?
            </p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'package-delete')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" @click="deletePackage()">Hapus Paket</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('packagesPage', (initialItems) => ({
                    items: initialItems,
                    viewMode: 'cards',
                    search: '',
                    statusFilter: '',
                    editingId: null,
                    detailItem: null,
                    deletingItem: null,
                    errors: {},
                    form: { name: '', download_mbps: 20, upload_mbps: 10, price: 200000, mikrotik_profile: 'PROF-HOME-20M', description: '', status: 'Aktif' },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(p => {
                            const matchQ = !q || p.name.toLowerCase().includes(q) || p.mikrotik_profile.toLowerCase().includes(q);
                            const matchStatus = !this.statusFilter || p.status === this.statusFilter;
                            return matchQ && matchStatus;
                        });
                    },

                    openCreate() {
                        this.editingId = null;
                        this.errors = {};
                        this.form = { name: '', download_mbps: 30, upload_mbps: 15, price: 250000, mikrotik_profile: '', description: '', status: 'Aktif' };
                        this.$dispatch('open-modal', 'package-form');
                    },

                    openEdit(pkg) {
                        this.editingId = pkg.id;
                        this.errors = {};
                        this.form = { ...pkg };
                        this.$dispatch('open-modal', 'package-form');
                    },

                    openDetail(pkg) {
                        this.detailItem = pkg;
                        this.$dispatch('open-modal', 'package-detail');
                    },

                    async savePackage() {
                        this.errors = {};
                        if (!this.form.name.trim()) this.errors.name = 'Nama paket wajib diisi.';
                        if (!this.form.price || this.form.price <= 0) this.errors.price = 'Harga bulanan harus lebih dari 0.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/packages/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(i => i.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Paket Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('packages.store')), 'POST', this.form);
                                this.items.push(res.item);
                                window.notify('success', 'Paket Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'package-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Paket', err.message);
                        }
                    },

                    async toggleStatus(pkg) {
                        try {
                            const res = await window.apiRequest(`/packages/${pkg.id}/toggle`, 'PATCH');
                            pkg.status = res.status;
                            window.notify('info', 'Status Paket Diubah', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Status', err.message);
                        }
                    },

                    confirmDelete(pkg) {
                        this.deletingItem = pkg;
                        this.$dispatch('open-modal', 'package-delete');
                    },

                    async deletePackage() {
                        if (!this.deletingItem) return;
                        try {
                            const res = await window.apiRequest(`/packages/${this.deletingItem.id}`, 'DELETE');
                            this.items = this.items.filter(i => i.id !== this.deletingItem.id);
                            this.$dispatch('close-modal', 'package-delete');
                            window.notify('warning', 'Paket Dihapus', res.message);
                        } catch (err) {
                            this.$dispatch('close-modal', 'package-delete');
                            window.notify('error', 'Tidak Dapat Menghapus', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
