@extends('layouts.app')

@section('title', 'Invoice Manual')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Keuangan', 'url' => route('billing.index')],
        ['label' => 'Invoice Manual'],
    ]" />
@endsection

@section('content')
    <div x-data="manualInvoicePage(@js($manualInvoices), @js($customers))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Invoice Manual</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Tagihan di luar paket bulanan rutin (biaya pemasangan baru, relokasi kabel, penggantian perangkat, atau biaya tambahan lainnya).
                </p>
            </div>

            <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                Tambah Invoice
            </x-ui.button>
        </div>

        {{-- 4 Kartu Ringkasan Dinamis (Seperti Referensi Gambar 3) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Total Belum Dibayar --}}
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600 shrink-0">
                        <x-lucide-alert-triangle class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Total Belum Dibayar</p>
                        <p class="text-[11px] text-slate-500">Nominal menunggu pembayaran</p>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900" x-text="window.formatRupiah(unpaidSum)"></p>
                <div class="mt-2 flex items-center justify-between text-xs">
                    <span class="text-slate-500" x-text="unpaidPercent + '%'"></span>
                    <span class="font-medium text-red-600" x-text="unpaidItems.length + ' invoice'"></span>
                </div>
            </div>

            {{-- Jumlah Transaksi --}}
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy-50 text-navy-900 shrink-0">
                        <x-lucide-file-text class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Jumlah Transaksi</p>
                        <p class="text-[11px] text-slate-500">Invoice belum lunas</p>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900" x-text="unpaidItems.length"></p>
                <div class="mt-2 flex items-center justify-between text-xs">
                    <span class="text-slate-500" x-text="unpaidPercent + '%'"></span>
                    <span class="font-medium text-navy-900" x-text="'dari ' + items.length + ' transaksi'"></span>
                </div>
            </div>

            {{-- Total Sudah Dibayar --}}
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 shrink-0">
                        <x-lucide-circle-check class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Total Sudah Dibayar</p>
                        <p class="text-[11px] text-slate-500">Total revenue tercatat</p>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900" x-text="window.formatRupiah(paidSum)"></p>
                <div class="mt-2 flex items-center justify-between text-xs">
                    <span class="text-slate-500" x-text="paidPercent + '%'"></span>
                    <span class="font-medium text-emerald-600" x-text="paidItems.length + ' invoice'"></span>
                </div>
            </div>

            {{-- Transaksi Selesai --}}
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 shrink-0">
                        <x-lucide-wallet class="w-5 h-5" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Transaksi Selesai</p>
                        <p class="text-[11px] text-slate-500">Jumlah pembayaran valid</p>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-900" x-text="paidItems.length"></p>
                <div class="mt-2 flex items-center justify-between text-xs">
                    <span class="text-slate-500" x-text="paidPercent + '%'"></span>
                    <span class="font-medium text-brand-600" x-text="'dari ' + items.length + ' transaksi'"></span>
                </div>
            </div>
        </div>

        {{-- Tabel Invoice Manual --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative flex-1 max-w-md">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-lucide-search class="w-4 h-4" />
                        </span>
                        <input
                            type="text"
                            x-model="search"
                            @input="page = 1"
                            placeholder="Cari nama, phone, nomor invoice..."
                            class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select x-model="monthFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Bulan</option>
                            <option value="Desember">Desember</option>
                            <option value="November">November</option>
                        </select>
                        <select x-model="yearFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Tahun</option>
                            <option value="2026">2026</option>
                            <option value="2025">2025</option>
                        </select>
                        <select x-model.number="perPage" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                        </select>
                    </div>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3.5">No.</th>
                    <th class="px-4 py-3.5">No. Invoice</th>
                    <th class="px-4 py-3.5">Pelanggan</th>
                    <th class="px-4 py-3.5">No. Telepon</th>
                    <th class="px-4 py-3.5">Keterangan &amp; Total</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="(inv, idx) in paginatedItems" :key="inv.invoice_number">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-4 py-3.5 text-xs text-slate-500" x-text="((page - 1) * perPage) + idx + 1 + '.'"></td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <a :href="'/billing/' + inv.invoice_number" class="font-mono text-xs font-semibold text-navy-900 hover:text-brand-600" x-text="inv.invoice_number"></a>
                        <p class="text-[11px] text-slate-500" x-text="inv.issued_at"></p>
                    </td>
                    <td class="px-4 py-3.5">
                        <p class="font-semibold text-slate-900" x-text="inv.customer_name"></p>
                        <p class="text-xs text-slate-500" x-text="inv.customer_id"></p>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-700" x-text="inv.customer_phone"></td>
                    <td class="px-4 py-3.5">
                        <p class="text-xs text-slate-800" x-text="inv.package_name"></p>
                        <p class="text-xs font-bold text-navy-900 mt-0.5" x-text="window.formatRupiah(inv.total)"></p>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="inv.status === 'Lunas' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20'"
                            x-text="inv.status"
                        ></span>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <button
                                type="button"
                                x-show="inv.status !== 'Lunas'"
                                @click="markPaid(inv)"
                                class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700 cursor-pointer"
                            >
                                Lunaskan
                            </button>
                            <a :href="'/billing/' + inv.invoice_number" class="rounded-lg border border-slate-200 p-1.5 text-navy-900 hover:bg-navy-50" title="Cetak">
                                <x-lucide-printer class="w-3.5 h-3.5" />
                            </a>
                            <button type="button" @click="removeItem(inv)" class="rounded-lg border border-slate-200 p-1.5 text-red-600 hover:bg-red-50 cursor-pointer" title="Hapus">
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="7" class="p-6">
                    <x-ui.empty-state
                        icon="receipt"
                        title="Belum ada invoice manual"
                        description="Tidak ada invoice manual yang sesuai filter. Klik Tambah Invoice untuk membuat tagihan khusus."
                    >
                        <x-ui.button variant="primary" size="sm" icon="plus" @click="openCreate()">
                            Tambah Invoice
                        </x-ui.button>
                    </x-ui.empty-state>
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Tambah Invoice Manual --}}
        <x-ui.modal name="manual-create" title="Tambah Invoice Manual" subtitle="Untuk biaya pemasangan, perbaikan kabel, atau tagihan insidental." maxWidth="md">
            <form id="manual-create-form" @submit.prevent="createManual()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pelanggan <span class="text-red-500">*</span></label>
                    <select x-model="form.customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih pelanggan...</option>
                        <template x-for="c in customers" :key="c.id">
                            <option :value="c.id" x-text="c.name + ' (' + c.phone + ')'"></option>
                        </template>
                    </select>
                    <p x-show="errors.customer_id" x-text="errors.customer_id" class="mt-1 text-xs text-red-600"></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Tagihan <span class="text-red-500">*</span></label>
                    <input type="text" x-model="form.description" placeholder="Contoh: Biaya Pasang Baru / Ganti Kabel Dropcore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    <p x-show="errors.description" x-text="errors.description" class="mt-1 text-xs text-red-600"></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nominal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" x-model.number="form.total" min="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.total" x-text="errors.total" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jatuh Tempo</label>
                        <input type="date" x-model="form.due_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'manual-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="manual-create-form" variant="primary" icon="check">Buat Invoice Manual</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('manualInvoicePage', (initialItems, customers) => ({
                    items: initialItems,
                    customers,
                    search: '',
                    monthFilter: '',
                    yearFilter: '{{ now()->format('Y') }}',
                    page: 1,
                    perPage: 10,
                    errors: {},
                    form: { customer_id: '', description: '', total: 150000, due_date: '{{ now()->addDays(7)->format('Y-m-d') }}' },

                    get scopedItems() {
                        return this.items.filter(i => (!this.monthFilter || i.month === this.monthFilter) && (!this.yearFilter || i.year === this.yearFilter));
                    },
                    get unpaidItems() { return this.scopedItems.filter(i => i.status !== 'Lunas'); },
                    get paidItems() { return this.scopedItems.filter(i => i.status === 'Lunas'); },
                    get unpaidSum() { return this.unpaidItems.reduce((s, i) => s + Number(i.total), 0); },
                    get paidSum() { return this.paidItems.reduce((s, i) => s + Number(i.total), 0); },
                    get unpaidPercent() { return this.scopedItems.length ? Math.round((this.unpaidItems.length / this.scopedItems.length) * 100) : 0; },
                    get paidPercent() { return this.scopedItems.length ? Math.round((this.paidItems.length / this.scopedItems.length) * 100) : 0; },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.scopedItems.filter(i => !q || i.invoice_number.toLowerCase().includes(q) || i.customer_name.toLowerCase().includes(q) || i.customer_phone.toLowerCase().includes(q) || i.package_name.toLowerCase().includes(q));
                    },
                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openCreate() {
                        this.errors = {};
                        this.form = { customer_id: '', description: '', total: 150000, due_date: '{{ now()->addDays(7)->format('Y-m-d') }}' };
                        this.$dispatch('open-modal', 'manual-create');
                    },

                    async createManual() {
                        this.errors = {};
                        if (!this.form.customer_id) this.errors.customer_id = 'Pilih pelanggan.';
                        if (!this.form.description.trim()) this.errors.description = 'Deskripsi tagihan wajib diisi.';
                        if (!this.form.total || this.form.total <= 0) this.errors.total = 'Nominal harus lebih dari 0.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            const res = await window.apiRequest(@js(route('billing.manual.store')), 'POST', this.form);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'manual-create');
                            window.notify('success', 'Invoice Manual Dibuat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Membuat Invoice', err.message);
                        }
                    },

                    async markPaid(inv) {
                        try {
                            const res = await window.apiRequest(`/billing/${inv.invoice_number}/pay`, 'POST', {});
                            inv.status = res.status;
                            window.notify('success', 'Pembayaran Dicatat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Melunaskan', err.message);
                        }
                    },

                    async removeItem(inv) {
                        try {
                            const res = await window.apiRequest(`/billing/${inv.invoice_number}`, 'DELETE');
                            this.items = this.items.filter(i => i.invoice_number !== inv.invoice_number);
                            window.notify('warning', 'Invoice Dihapus', res.message);
                        } catch (err) {
                            window.notify('error', 'Tidak Dapat Menghapus', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
