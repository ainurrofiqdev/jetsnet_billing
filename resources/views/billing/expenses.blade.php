@extends('layouts.app')

@section('title', 'Pengeluaran Operasional')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Keuangan', 'url' => route('billing.index')],
        ['label' => 'Pengeluaran'],
    ]" />
@endsection

@section('content')
    <div x-data="expensesPage(@js($expenses))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Pengeluaran Operasional</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Catat biaya bandwidth upstream, listrik POP, pembelian material kabel/ONT, dan operasional teknisi.
                </p>
            </div>

            <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                Catat Pengeluaran
            </x-ui.button>
        </div>

        {{-- 3 Kartu Ringkas --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Total Pengeluaran (Filter)</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="window.formatRupiah(totalFiltered)"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Bandwidth &amp; Listrik POP</p>
                <p class="mt-1.5 text-2xl font-bold text-navy-900" x-text="window.formatRupiah(infraSum)"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Material &amp; Lapangan</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600" x-text="window.formatRupiah(fieldSum)"></p>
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
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari keterangan, kode, PIC..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="categoryFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Kategori</option>
                            <option value="Bandwidth Upstream">Bandwidth Upstream</option>
                            <option value="Listrik & POP">Listrik &amp; POP</option>
                            <option value="Material & Kabel">Material &amp; Kabel</option>
                            <option value="Operasional Teknisi">Operasional Teknisi</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                        <select x-model="monthFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Bulan</option>
                            <option value="Desember">Desember</option>
                            <option value="November">November</option>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> transaksi</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Kode &amp; Tanggal</th>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-5 py-3.5">Keterangan Pengeluaran</th>
                    <th class="px-5 py-3.5">Penanggung Jawab</th>
                    <th class="px-5 py-3.5 text-right">Nominal</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="exp in paginatedItems" :key="exp.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="font-mono text-xs font-semibold text-navy-900" x-text="exp.id"></p>
                        <p class="text-[11px] text-slate-500" x-text="exp.date"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <x-ui.badge variant="navy" size="sm"><span x-text="exp.category"></span></x-ui.badge>
                    </td>
                    <td class="px-5 py-3.5 text-xs text-slate-800" x-text="exp.description"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-medium text-slate-700" x-text="exp.pic"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs font-bold text-red-600" x-text="window.formatRupiah(exp.amount)"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" @click="openEdit(exp)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-pencil class="w-3.5 h-3.5" /></button>
                            <button type="button" @click="confirmDelete(exp)" class="rounded-lg border border-slate-200 p-1.5 text-red-600 hover:bg-red-50 cursor-pointer"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                        </div>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="6" class="p-6">
                    <x-ui.empty-state icon="wallet" title="Belum ada data pengeluaran" description="Tidak ada pengeluaran pada kategori atau bulan terpilih." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Tambah/Edit Pengeluaran --}}
        <x-ui.modal name="expense-form" title="Formulir Pengeluaran Operasional" maxWidth="md">
            <form id="expense-form-el" @submit.prevent="save()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal</label>
                        <input type="date" x-model="form.date" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                        <select x-model="form.category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Bandwidth Upstream">Bandwidth Upstream</option>
                            <option value="Listrik & POP">Listrik &amp; POP</option>
                            <option value="Material & Kabel">Material &amp; Kabel</option>
                            <option value="Operasional Teknisi">Operasional Teknisi</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" x-model.number="form.amount" min="1000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Penanggung Jawab</label>
                        <input type="text" x-model="form.pic" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan <span class="text-red-500">*</span></label>
                    <textarea rows="2" x-model="form.description" required placeholder="Uraian pengeluaran..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'expense-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="expense-form-el" variant="primary" icon="check">Simpan Pengeluaran</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        <x-ui.modal name="expense-delete" title="Hapus Data Pengeluaran" maxWidth="sm">
            <p class="text-sm text-slate-600">Yakin ingin menghapus pengeluaran <strong x-text="deletingItem?.id"></strong>?</p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'expense-delete')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" @click="remove()">Ya, Hapus</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('expensesPage', (initialItems) => ({
                    items: initialItems,
                    search: '',
                    categoryFilter: '',
                    monthFilter: '',
                    page: 1,
                    perPage: 10,
                    editingId: null,
                    deletingItem: null,
                    form: { date: '{{ now()->format('Y-m-d') }}', category: 'Material & Kabel', description: '', pic: @js($defaultPic), amount: 0 },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(e => {
                            const matchQ = !q || e.id.toLowerCase().includes(q) || e.description.toLowerCase().includes(q) || e.pic.toLowerCase().includes(q);
                            const matchC = !this.categoryFilter || e.category === this.categoryFilter;
                            const matchM = !this.monthFilter || e.month === this.monthFilter;
                            return matchQ && matchC && matchM;
                        });
                    },
                    get totalFiltered() { return this.filteredItems.reduce((s, e) => s + Number(e.amount), 0); },
                    get infraSum() { return this.filteredItems.filter(e => ['Bandwidth Upstream', 'Listrik & POP'].includes(e.category)).reduce((s, e) => s + Number(e.amount), 0); },
                    get fieldSum() { return this.filteredItems.filter(e => ['Material & Kabel', 'Operasional Teknisi'].includes(e.category)).reduce((s, e) => s + Number(e.amount), 0); },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openCreate() {
                        this.editingId = null;
                        this.form = { date: '{{ now()->format('Y-m-d') }}', category: 'Material & Kabel', description: '', pic: @js($defaultPic), amount: 0 };
                        this.$dispatch('open-modal', 'expense-form');
                    },
                    openEdit(exp) { this.editingId = exp.id; this.form = { ...exp }; this.$dispatch('open-modal', 'expense-form'); },

                    async save() {
                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/finance/expenses/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(e => e.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Pengeluaran Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('finance.expenses.store')), 'POST', this.form);
                                this.items.unshift(res.item);
                                window.notify('success', 'Pengeluaran Dicatat', res.message);
                            }
                            this.$dispatch('close-modal', 'expense-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Pengeluaran', err.message);
                        }
                    },

                    confirmDelete(exp) { this.deletingItem = exp; this.$dispatch('open-modal', 'expense-delete'); },
                    async remove() {
                        if (!this.deletingItem) return;
                        try {
                            const res = await window.apiRequest(`/finance/expenses/${this.deletingItem.id}`, 'DELETE');
                            this.items = this.items.filter(e => e.id !== this.deletingItem.id);
                            window.notify('warning', 'Pengeluaran Dihapus', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menghapus', err.message);
                        }
                        this.$dispatch('close-modal', 'expense-delete');
                    },
                }));
            });
        </script>
    @endpush
@endsection
