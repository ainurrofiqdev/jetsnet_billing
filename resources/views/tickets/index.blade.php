@extends('layouts.app')

@section('title', 'Manajemen Tiket Gangguan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Tiket Gangguan'],
    ]" />
@endsection

@section('content')
    <div x-data="ticketsPage(@js($tickets), @js($subscriptions), @js($technicians))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Tiket Gangguan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola pengaduan pelanggan, penugasan teknisi, prioritas penanganan, dan timeline penyelesaian.
                </p>
            </div>

            <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                Buat Tiket Baru
            </x-ui.button>
        </div>

        {{-- Ringkasan Tiket --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Baru</p>
                <p class="mt-1 text-2xl font-bold text-blue-600" x-text="items.filter(t => t.status === 'Baru').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Diproses</p>
                <p class="mt-1 text-2xl font-bold text-amber-600" x-text="items.filter(t => t.status === 'Diproses').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Menunggu</p>
                <p class="mt-1 text-2xl font-bold text-orange-600" x-text="items.filter(t => t.status === 'Menunggu').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Selesai</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600" x-text="items.filter(t => t.status === 'Selesai').length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Ditutup</p>
                <p class="mt-1 text-2xl font-bold text-slate-600" x-text="items.filter(t => t.status === 'Ditutup').length"></p>
            </div>
        </div>

        {{-- Tabel Tiket --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari no. tiket, pelanggan, keluhan..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>

                        <select x-model="categoryFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Kategori</option>
                            <option value="Internet Lambat">Internet Lambat</option>
                            <option value="Tidak Ada Koneksi">Tidak Ada Koneksi</option>
                            <option value="Gangguan Perangkat">Gangguan Perangkat</option>
                            <option value="Gangguan Kabel">Gangguan Kabel</option>
                            <option value="Permintaan Bantuan Lainnya">Permintaan Bantuan Lainnya</option>
                        </select>

                        <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status</option>
                            <option value="Baru">Baru</option>
                            <option value="Diproses">Diproses</option>
                            <option value="Menunggu">Menunggu</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Ditutup">Ditutup</option>
                        </select>

                        <select x-model="priorityFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Prioritas</option>
                            <option value="Darurat">Darurat</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Rendah">Rendah</option>
                        </select>
                    </div>

                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> tiket</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Nomor Tiket</th>
                    <th class="px-5 py-3.5">Pelanggan &amp; Sub</th>
                    <th class="px-5 py-3.5">Kategori &amp; Deskripsi</th>
                    <th class="px-5 py-3.5">Teknisi</th>
                    <th class="px-5 py-3.5">Prioritas</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="t in paginatedItems" :key="t.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <a :href="'/tickets/' + t.id" class="font-mono text-xs font-semibold text-navy-900 hover:text-brand-600" x-text="t.id"></a>
                        <p class="text-[11px] text-slate-500" x-text="t.reported_at"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="font-semibold text-slate-900" x-text="t.customer_name"></p>
                        <p class="font-mono text-[11px] text-slate-500" x-text="t.subscription_id"></p>
                    </td>
                    <td class="px-5 py-3.5 max-w-xs">
                        <p class="text-xs font-semibold text-slate-800" x-text="t.category"></p>
                        <p class="text-xs text-slate-600 line-clamp-2" x-text="t.description"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-medium text-slate-800" x-text="t.technician"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="priorityBadgeClass(t.priority)" x-text="t.priority"></span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(t.status)" x-text="t.status"></span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <a :href="'/tickets/' + t.id" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-navy-900 hover:bg-navy-50">
                            <x-lucide-eye class="w-3.5 h-3.5" />
                            Detail &amp; Timeline
                        </a>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="7" class="p-6">
                    <x-ui.empty-state icon="ticket" title="Tiket tidak ditemukan" description="Coba ubah filter kategori, status, atau prioritas." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Buat Tiket Baru --}}
        <x-ui.modal name="ticket-create" title="Buat Tiket Gangguan Baru" maxWidth="lg">
            <form id="ticket-create-form" @submit.prevent="createTicket()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Layanan Langganan Pelanggan <span class="text-red-500">*</span></label>
                        <select x-model="form.subscription_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih layanan...</option>
                            <template x-for="s in subscriptions" :key="s.id">
                                <option :value="s.id" x-text="s.id + ' — ' + s.customer_name"></option>
                            </template>
                        </select>
                        <p x-show="errors.subscription_id" x-text="errors.subscription_id" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori Gangguan</label>
                        <select x-model="form.category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Internet Lambat">Internet Lambat</option>
                            <option value="Tidak Ada Koneksi">Tidak Ada Koneksi</option>
                            <option value="Gangguan Perangkat">Gangguan Perangkat</option>
                            <option value="Gangguan Kabel">Gangguan Kabel</option>
                            <option value="Permintaan Bantuan Lainnya">Permintaan Bantuan Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Prioritas</label>
                        <select x-model="form.priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Rendah">Rendah</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Darurat">Darurat</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Assign Teknisi</label>
                        <select x-model="form.technician" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Belum Ditugaskan">Belum Ditugaskan</option>
                            <template x-for="tech in technicians" :key="tech">
                                <option :value="tech" x-text="tech"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Keluhan <span class="text-red-500">*</span></label>
                    <textarea rows="3" x-model="form.description" placeholder="Jelaskan kendala pelanggan secara singkat..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <p x-show="errors.description" x-text="errors.description" class="mt-1 text-xs text-red-600"></p>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'ticket-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="ticket-create-form" variant="primary" icon="check">Buat Tiket</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('ticketsPage', (initialItems, subscriptions, technicians) => ({
                    items: initialItems,
                    subscriptions,
                    technicians,
                    search: '',
                    categoryFilter: '',
                    statusFilter: '',
                    priorityFilter: '',
                    page: 1,
                    perPage: 6,
                    errors: {},
                    form: { subscription_id: '', category: 'Internet Lambat', priority: 'Sedang', technician: 'Belum Ditugaskan', description: '' },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(t => {
                            const matchQ = !q || t.id.toLowerCase().includes(q) || t.customer_name.toLowerCase().includes(q) || t.description.toLowerCase().includes(q);
                            const matchCat = !this.categoryFilter || t.category === this.categoryFilter;
                            const matchStatus = !this.statusFilter || t.status === this.statusFilter;
                            const matchPrio = !this.priorityFilter || t.priority === this.priorityFilter;
                            return matchQ && matchCat && matchStatus && matchPrio;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openCreate() {
                        this.errors = {};
                        this.form = { subscription_id: '', category: 'Internet Lambat', priority: 'Sedang', technician: 'Belum Ditugaskan', description: '' };
                        this.$dispatch('open-modal', 'ticket-create');
                    },

                    async createTicket() {
                        this.errors = {};
                        if (!this.form.subscription_id) this.errors.subscription_id = 'Pilih langganan pelanggan.';
                        if (!this.form.description.trim()) this.errors.description = 'Deskripsi keluhan wajib diisi.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            const res = await window.apiRequest(@js(route('tickets.store')), 'POST', this.form);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'ticket-create');
                            window.notify('success', 'Tiket Dibuat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Membuat Tiket', err.message);
                        }
                    },

                    statusBadgeClass(status) {
                        return {
                            'Baru': 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20',
                            'Diproses': 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                            'Menunggu': 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                            'Selesai': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                            'Ditutup': 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/15',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },

                    priorityBadgeClass(prio) {
                        return {
                            'Darurat': 'bg-red-100 text-red-800',
                            'Tinggi': 'bg-red-50 text-red-700',
                            'Sedang': 'bg-amber-50 text-amber-700',
                            'Rendah': 'bg-slate-100 text-slate-600',
                        }[prio] || 'bg-slate-100 text-slate-600';
                    },
                }));
            });
        </script>
    @endpush
@endsection
