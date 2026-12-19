@extends('layouts.app')

@section('title', 'Manajemen Pembayaran')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Pembayaran'],
    ]" />
@endsection

@section('content')
    <div x-data="paymentsPage(@js($payments), @js($invoices))" class="space-y-6">
        {{-- Header --}}
        <div class="no-print flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Pembayaran</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau transaksi masuk dari Tunai, Transfer Bank, E-Wallet, QRIS, serta verifikasi setoran.
                </p>
            </div>

            <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                Catat Pembayaran
            </x-ui.button>
        </div>

        {{-- Ringkasan --}}
        <div class="no-print grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Total Terverifikasi</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600" x-text="window.formatRupiah(totalVerified)"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Menunggu Verifikasi</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600" x-text="items.filter(i => i.status === 'Menunggu Verifikasi').length + ' transaksi'"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Ditolak</p>
                <p class="mt-1.5 text-2xl font-bold text-red-600" x-text="items.filter(i => i.status === 'Ditolak').length + ' transaksi'"></p>
            </div>
        </div>

        {{-- Tabel Pembayaran --}}
        <x-ui.data-table class="no-print">
            <x-slot:toolbar>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input
                                type="text"
                                x-model="search"
                                @input="page = 1"
                                placeholder="Cari ID bayar, invoice, pelanggan..."
                                class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            />
                        </div>

                        <select x-model="methodFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Metode</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="E-Wallet">E-Wallet</option>
                            <option value="QRIS">QRIS</option>
                        </select>

                        <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status</option>
                            <option value="Terverifikasi">Terverifikasi</option>
                            <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>

                        <input type="date" x-model="dateFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm" />
                    </div>

                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> transaksi</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">ID Pembayaran</th>
                    <th class="px-5 py-3.5">Nomor Invoice</th>
                    <th class="px-5 py-3.5">Pelanggan</th>
                    <th class="px-5 py-3.5">Tanggal Bayar</th>
                    <th class="px-5 py-3.5">Metode</th>
                    <th class="px-5 py-3.5">Jumlah</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="pay in paginatedItems" :key="pay.id">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-semibold text-navy-900" x-text="pay.id"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-slate-700" x-text="pay.invoice_number"></td>
                    <td class="px-5 py-3.5">
                        <p class="font-semibold text-slate-900" x-text="pay.customer_name"></p>
                        <p class="text-xs text-slate-500" x-text="pay.collected_by"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600" x-text="pay.paid_at"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <x-ui.badge variant="navy" size="sm"><span x-text="pay.method"></span></x-ui.badge>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-bold text-slate-900" x-text="window.formatRupiah(pay.amount)"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(pay.status)">
                            <span x-text="pay.status"></span>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" @click="openDetail(pay)" title="Detail Transaksi" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer">
                                <x-lucide-eye class="w-3.5 h-3.5" />
                            </button>
                            @if ($canVerify)
                                <button
                                    type="button"
                                    x-show="pay.status === 'Menunggu Verifikasi'"
                                    @click="openVerify(pay)"
                                    title="Verifikasi Pembayaran"
                                    class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 cursor-pointer"
                                >
                                    Verifikasi
                                </button>
                            @endif
                            <button
                                type="button"
                                @click="openReceipt(pay)"
                                title="Cetak Bukti Pembayaran"
                                class="rounded-lg border border-slate-200 p-1.5 text-navy-900 hover:bg-navy-50 cursor-pointer"
                            >
                                <x-lucide-printer class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="8" class="p-6">
                    <x-ui.empty-state icon="credit-card" title="Transaksi pembayaran tidak ditemukan" description="Coba ubah filter tanggal, metode, atau status transaksi." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Catat Pembayaran --}}
        <x-ui.modal name="payment-create" title="Catat Pembayaran Baru" maxWidth="md">
            <form id="payment-create-form" @submit.prevent="createPayment()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Invoice <span class="text-red-500">*</span></label>
                    <select x-model="form.invoice_number" @change="syncInvoiceAmount()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih invoice...</option>
                        <template x-for="inv in invoices" :key="inv.invoice_number">
                            <option :value="inv.invoice_number" x-text="inv.invoice_number + ' — ' + inv.customer_name + ' (' + window.formatRupiah(inv.total) + ')'"></option>
                        </template>
                    </select>
                    <p x-show="errors.invoice_number" x-text="errors.invoice_number" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Metode Pembayaran</label>
                        <select x-model="form.method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Tunai">Tunai</option>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="E-Wallet">E-Wallet</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah (Rp)</label>
                        <input type="number" x-model.number="form.amount" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan / Referensi</label>
                    <textarea rows="2" x-model="form.notes" placeholder="Nomor referensi transfer / nama penyetor..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'payment-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="payment-create-form" variant="primary" icon="check">Simpan Transaksi</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail & Verifikasi Pembayaran --}}
        <x-ui.modal name="payment-detail" title="Detail & Verifikasi Transaksi" maxWidth="md">
            <template x-if="activeItem">
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-navy-900" x-text="activeItem.id"></span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(activeItem.status)" x-text="activeItem.status"></span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                        <div><p class="text-slate-500">Pelanggan</p><p class="font-semibold text-slate-900" x-text="activeItem.customer_name"></p></div>
                        <div><p class="text-slate-500">No. Invoice</p><p class="font-mono font-semibold text-slate-900" x-text="activeItem.invoice_number"></p></div>
                        <div><p class="text-slate-500">Metode</p><p class="font-semibold text-slate-900" x-text="activeItem.method"></p></div>
                        <div><p class="text-slate-500">Jumlah</p><p class="font-bold text-emerald-700" x-text="window.formatRupiah(activeItem.amount)"></p></div>
                        <div><p class="text-slate-500">Referensi</p><p class="font-mono text-slate-800" x-text="activeItem.reference"></p></div>
                        <div><p class="text-slate-500">Penerima</p><p class="text-slate-800" x-text="activeItem.collected_by"></p></div>
                    </div>
                    <p class="text-xs text-slate-600"><strong>Catatan:</strong> <span x-text="activeItem.notes"></span></p>
                </div>
            </template>
            <x-slot:footer>
                @if ($canVerify)
                    <template x-if="activeItem && activeItem.status === 'Menunggu Verifikasi'">
                        <div class="flex items-center gap-2">
                            <x-ui.button variant="danger" size="sm" @click="setStatus('Ditolak')">Tolak</x-ui.button>
                            <x-ui.button variant="primary" size="sm" icon="circle-check" @click="setStatus('Terverifikasi')">Setujui &amp; Verifikasi</x-ui.button>
                        </div>
                    </template>
                @endif
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'payment-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Bukti Pembayaran Siap Cetak --}}
        <x-ui.modal name="payment-receipt" title="Bukti Pembayaran Resmi" maxWidth="md">
            <template x-if="activeItem">
                <div class="rounded-xl border border-slate-200 p-5 space-y-4 bg-white">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div>
                            <p class="text-sm font-bold text-navy-900">PT JetsNet Nusantara</p>
                            <p class="text-[11px] text-slate-500">Kwitansi Pembayaran Layanan Internet</p>
                        </div>
                        <span class="font-mono text-xs font-bold text-navy-900" x-text="activeItem.id"></span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between"><span class="text-slate-500">Telah Diterima Dari</span><span class="font-semibold text-slate-900" x-text="activeItem.customer_name"></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Untuk Pembayaran</span><span class="font-mono font-semibold text-slate-900" x-text="activeItem.invoice_number"></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Tanggal Transaksi</span><span class="text-slate-800" x-text="activeItem.paid_at"></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Metode Pembayaran</span><span class="text-slate-800" x-text="activeItem.method"></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="font-semibold text-emerald-700" x-text="activeItem.status"></span></div>
                    </div>
                    <div class="rounded-lg bg-navy-50 px-4 py-3 flex items-center justify-between">
                        <span class="text-xs font-semibold text-navy-900">Nominal Dibayar</span>
                        <span class="text-base font-bold text-navy-950" x-text="window.formatRupiah(activeItem.amount)"></span>
                    </div>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'payment-receipt')">Tutup</x-ui.button>
                <x-ui.button variant="primary" icon="printer" onclick="window.print()">Cetak Bukti</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('paymentsPage', (initialItems, invoices) => ({
                    items: initialItems,
                    invoices,
                    search: '',
                    methodFilter: '',
                    statusFilter: '',
                    dateFilter: '',
                    page: 1,
                    perPage: 6,
                    activeItem: null,
                    errors: {},
                    form: { invoice_number: '', method: 'Transfer Bank', amount: 0, notes: '' },

                    get totalVerified() {
                        return this.items.filter(i => i.status === 'Terverifikasi').reduce((s, i) => s + Number(i.amount), 0);
                    },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(p => {
                            const matchQ = !q || p.id.toLowerCase().includes(q) || p.invoice_number.toLowerCase().includes(q) || p.customer_name.toLowerCase().includes(q);
                            const matchMethod = !this.methodFilter || p.method === this.methodFilter;
                            const matchStatus = !this.statusFilter || p.status === this.statusFilter;
                            const matchDate = !this.dateFilter || p.paid_at.startsWith(this.dateFilter);
                            return matchQ && matchMethod && matchStatus && matchDate;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openCreate() {
                        this.errors = {};
                        this.form = { invoice_number: '', method: 'Transfer Bank', amount: 0, notes: '' };
                        this.$dispatch('open-modal', 'payment-create');
                    },

                    syncInvoiceAmount() {
                        const inv = this.invoices.find(i => i.invoice_number === this.form.invoice_number);
                        if (inv) this.form.amount = inv.total;
                    },

                    async createPayment() {
                        this.errors = {};
                        if (!this.form.invoice_number) {
                            this.errors.invoice_number = 'Pilih nomor invoice.';
                            return;
                        }
                        try {
                            const res = await window.apiRequest(@js(route('payments.store')), 'POST', this.form);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'payment-create');
                            window.notify('success', 'Pembayaran Dicatat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mencatat Pembayaran', err.message);
                        }
                    },

                    openDetail(pay) { this.activeItem = pay; this.$dispatch('open-modal', 'payment-detail'); },
                    openVerify(pay) { this.activeItem = pay; this.$dispatch('open-modal', 'payment-detail'); },
                    openReceipt(pay) { this.activeItem = pay; this.$dispatch('open-modal', 'payment-receipt'); },

                    async setStatus(newStatus) {
                        if (!this.activeItem) return;
                        try {
                            const res = await window.apiRequest(`/payments/${this.activeItem.id}/verify`, 'PATCH', {
                                status: newStatus,
                            });
                            this.activeItem.status = res.status;
                            window.notify(newStatus === 'Terverifikasi' ? 'success' : 'warning', 'Status Diperbarui', res.message);
                        } catch (err) {
                            window.notify('error', 'Verifikasi Gagal', err.message);
                        }
                        this.$dispatch('close-modal', 'payment-detail');
                    },

                    statusBadgeClass(status) {
                        return {
                            'Terverifikasi': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                            'Menunggu Verifikasi': 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                            'Ditolak': 'bg-red-50 text-red-700 ring-1 ring-red-600/20',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },
                }));
            });
        </script>
    @endpush
@endsection
