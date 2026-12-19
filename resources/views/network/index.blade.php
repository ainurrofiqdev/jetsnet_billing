@extends('layouts.app')

@section('title', 'Monitoring Jaringan & Perangkat')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Monitoring Jaringan'],
    ]" />
@endsection

@section('content')
    <div x-data="networkPage(@js($devices))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Monitoring Jaringan &amp; Perangkat</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pemantauan status perangkat Router, Switch, Access Point, dan Server (simulasi dummy).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="refresh-cw" @click="simulateRefresh()">
                    <span x-text="refreshing ? 'Memeriksa...' : 'Refresh Status'"></span>
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" @click="$dispatch('open-modal', 'device-create')">
                    Tambah Perangkat
                </x-ui.button>
            </div>
        </div>

        {{-- 4 Kartu Status Jaringan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Total Perangkat</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="items.length"></p>
                <p class="mt-1 text-[11px] text-slate-500">5 kategori aktif</p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Perangkat Online</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600" x-text="items.filter(d => d.status === 'Online').length"></p>
                <p class="mt-1 text-[11px] text-emerald-600 font-medium">Terhubung normal</p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Perangkat Bermasalah</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600" x-text="items.filter(d => d.status === 'Bermasalah').length"></p>
                <p class="mt-1 text-[11px] text-amber-600 font-medium">Perlu pengecekan NOC</p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Perangkat Offline</p>
                <p class="mt-1.5 text-2xl font-bold text-red-600" x-text="items.filter(d => d.status === 'Offline').length"></p>
                <p class="mt-1 text-[11px] text-red-600 font-medium">Tidak merespons</p>
            </div>
        </div>

        {{-- Ringkasan Kondisi Jaringan --}}
        <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Ringkasan Kesehatan Jaringan</h2>
                    <p class="text-xs text-slate-500">Ketersediaan perangkat keseluruhan pada pengecekan terakhir.</p>
                </div>
                <span class="text-sm font-bold text-navy-900" x-text="uptimePercent + '% Sehat'"></span>
            </div>
            <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                <div class="bg-emerald-500 h-full transition-all" :style="'width: ' + (items.filter(d => d.status === 'Online').length / Math.max(1, items.length) * 100) + '%'"></div>
                <div class="bg-amber-500 h-full transition-all" :style="'width: ' + (items.filter(d => d.status === 'Bermasalah').length / Math.max(1, items.length) * 100) + '%'"></div>
                <div class="bg-red-500 h-full transition-all" :style="'width: ' + (items.filter(d => d.status === 'Offline').length / Math.max(1, items.length) * 100) + '%'"></div>
            </div>
        </div>

        {{-- Filter Kategori & Tabel Perangkat --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <template x-for="cat in ['Semua', 'Router', 'Switch', 'Access Point', 'Server']" :key="cat">
                            <button
                                type="button"
                                @click="categoryFilter = (cat === 'Semua' ? '' : cat); page = 1"
                                :class="(categoryFilter === '' && cat === 'Semua') || categoryFilter === cat
                                    ? 'bg-navy-900 text-white'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                                x-text="cat"
                            ></button>
                        </template>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="relative w-full sm:w-64">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-lucide-search class="w-4 h-4" />
                                </span>
                                <input type="text" x-model="search" @input="page = 1" placeholder="Cari nama, IP, atau lokasi..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                            </div>
                            <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Status</option>
                                <option value="Online">Online</option>
                                <option value="Bermasalah">Bermasalah</option>
                                <option value="Offline">Offline</option>
                            </select>
                        </div>
                        <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> perangkat</p>
                    </div>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Nama Perangkat</th>
                    <th class="px-5 py-3.5">Jenis</th>
                    <th class="px-5 py-3.5">IP Address</th>
                    <th class="px-5 py-3.5">Lokasi</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Terakhir Terdeteksi</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="dev in paginatedItems" :key="dev.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5">
                        <p class="font-semibold text-slate-900" x-text="dev.name"></p>
                        <p class="font-mono text-[11px] text-slate-500" x-text="dev.id + ' • CPU ' + dev.cpu_load"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <x-ui.badge variant="navy" size="sm"><span x-text="dev.type"></span></x-ui.badge>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-slate-800" x-text="dev.ip_address"></td>
                    <td class="px-5 py-3.5 text-xs text-slate-600" x-text="dev.location"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(dev.status)">
                            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(dev.status)"></span>
                            <span x-text="dev.status"></span>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500" x-text="dev.last_seen"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <button type="button" @click="openDetail(dev)" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            <x-lucide-eye class="w-3.5 h-3.5" />
                            Detail
                        </button>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="7" class="p-6">
                    <x-ui.empty-state icon="router" title="Perangkat tidak ditemukan" description="Ubah kategori atau filter status perangkat." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Detail Perangkat, Riwayat Gangguan, & Catatan Teknisi --}}
        <x-ui.modal name="device-detail" title="Detail Perangkat Jaringan" maxWidth="xl">
            <template x-if="activeDevice">
                <div class="space-y-5 text-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="font-mono text-slate-500" x-text="activeDevice.id + ' • ' + activeDevice.type"></p>
                            <h3 class="text-base font-bold text-slate-900 mt-0.5" x-text="activeDevice.name"></h3>
                            <p class="text-slate-600 mt-0.5" x-text="activeDevice.location"></p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold" :class="statusBadgeClass(activeDevice.status)" x-text="activeDevice.status"></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-slate-500">IP Address</p>
                            <p class="font-mono font-bold text-slate-900 mt-0.5" x-text="activeDevice.ip_address"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-slate-500">Uptime</p>
                            <p class="font-bold text-slate-900 mt-0.5" x-text="activeDevice.uptime"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-slate-500">Beban CPU</p>
                            <p class="font-bold text-slate-900 mt-0.5" x-text="activeDevice.cpu_load"></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                            <p class="text-slate-500">Memori</p>
                            <p class="font-bold text-slate-900 mt-0.5" x-text="activeDevice.memory_usage"></p>
                        </div>
                    </div>

                    {{-- Riwayat Gangguan --}}
                    <div class="space-y-2">
                        <p class="font-semibold text-slate-900 text-sm">Riwayat Gangguan</p>
                        <template x-if="activeDevice.incidents.length === 0">
                            <p class="text-slate-500 italic">Belum ada riwayat gangguan tercatat.</p>
                        </template>
                        <template x-for="(inc, idx) in activeDevice.incidents" :key="idx">
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                                <p class="font-semibold text-slate-800" x-text="inc.date + ' — ' + inc.issue"></p>
                                <p class="text-slate-600 mt-0.5" x-text="'Penanganan: ' + inc.resolution"></p>
                            </div>
                        </template>
                    </div>

                    {{-- Catatan Teknisi --}}
                    <div class="space-y-2.5 border-t border-slate-100 pt-4">
                        <p class="font-semibold text-slate-900 text-sm">Catatan Teknisi / NOC</p>
                        <div class="space-y-2 max-h-36 overflow-y-auto">
                            <template x-for="(note, idx) in activeDevice.notes" :key="idx">
                                <div class="rounded-lg border border-slate-200 p-2.5">
                                    <p class="text-[11px] font-semibold text-navy-900" x-text="note.author + ' • ' + note.time"></p>
                                    <p class="text-slate-700 mt-0.5" x-text="note.text"></p>
                                </div>
                            </template>
                        </div>
                        <form @submit.prevent="addNote()" class="flex gap-2">
                            <input type="text" x-model="newNote" placeholder="Tambahkan catatan pemeriksaan teknisi..." class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs" />
                            <x-ui.button type="submit" size="sm" variant="primary" icon="send">Simpan</x-ui.button>
                        </form>
                    </div>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'device-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Tambah Perangkat --}}
        <x-ui.modal name="device-create" title="Tambah Perangkat Jaringan" maxWidth="md">
            <form id="device-create-form" @submit.prevent="createDevice()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Perangkat <span class="text-red-500">*</span></label>
                    <input type="text" x-model="createForm.name" required placeholder="Contoh: SW-POP-C (CRS326)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Perangkat</label>
                        <select x-model="createForm.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Router">Router</option>
                            <option value="Switch">Switch</option>
                            <option value="Access Point">Access Point</option>
                            <option value="Server">Server</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">IP Address <span class="text-red-500">*</span></label>
                        <input type="text" x-model="createForm.ip_address" required placeholder="10.10.3.10" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi POP / Area <span class="text-red-500">*</span></label>
                    <input type="text" x-model="createForm.location" required placeholder="POP Cibitung" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'device-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="device-create-form" variant="primary" icon="check">Tambah Perangkat</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('networkPage', (initialItems) => ({
                    items: initialItems,
                    categoryFilter: '',
                    statusFilter: '',
                    search: '',
                    page: 1,
                    perPage: 6,
                    refreshing: false,
                    activeDevice: null,
                    newNote: '',
                    createForm: { name: '', type: 'Router', ip_address: '', location: '' },

                    get uptimePercent() {
                        if (!this.items.length) return 0;
                        return Math.round((this.items.filter(d => d.status === 'Online').length / this.items.length) * 100);
                    },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(d => {
                            const matchCat = !this.categoryFilter || d.type === this.categoryFilter;
                            const matchStatus = !this.statusFilter || d.status === this.statusFilter;
                            const matchQ = !q || d.name.toLowerCase().includes(q) || d.ip_address.toLowerCase().includes(q) || d.location.toLowerCase().includes(q);
                            return matchCat && matchStatus && matchQ;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    simulateRefresh() {
                        this.refreshing = true;
                        setTimeout(() => {
                            this.refreshing = false;
                            window.notify('success', 'Status Diperbarui', 'Pengecekan status dummy seluruh perangkat selesai.');
                        }, 800);
                    },

                    openDetail(dev) {
                        this.activeDevice = dev;
                        this.newNote = '';
                        this.$dispatch('open-modal', 'device-detail');
                    },

                    async addNote() {
                        if (!this.newNote.trim() || !this.activeDevice) return;
                        try {
                            const res = await window.apiRequest(`/network/${this.activeDevice.id}/notes`, 'POST', {
                                note: this.newNote.trim(),
                            });
                            this.activeDevice.notes.unshift(res.note);
                            this.newNote = '';
                            window.notify('success', 'Catatan Ditambahkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Catatan', err.message);
                        }
                    },

                    async createDevice() {
                        try {
                            const res = await window.apiRequest(@js(route('network.store')), 'POST', this.createForm);
                            this.items.unshift(res.item);
                            this.createForm = { name: '', type: 'Router', ip_address: '', location: '' };
                            this.$dispatch('close-modal', 'device-create');
                            window.notify('success', 'Perangkat Ditambahkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menambah Perangkat', err.message);
                        }
                    },

                    statusBadgeClass(status) {
                        return {
                            'Online': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                            'Bermasalah': 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                            'Offline': 'bg-red-50 text-red-700 ring-1 ring-red-600/20',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },

                    statusDotClass(status) {
                        return {
                            'Online': 'bg-emerald-500',
                            'Bermasalah': 'bg-amber-500',
                            'Offline': 'bg-red-500',
                        }[status] || 'bg-slate-500';
                    },
                }));
            });
        </script>
    @endpush
@endsection
