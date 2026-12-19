@extends('layouts.app')

@section('title', 'Daftar Tunggakan Pelanggan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Keuangan', 'url' => route('billing.index')],
        ['label' => 'Tunggakan'],
    ]" />
@endsection

@section('content')
    <div x-data="arrearsPage(@js($arrears))" class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Tunggakan Pelanggan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Daftar tagihan prabayar yang belum dibayar atau melewati jatuh tempo, siap untuk penagihan cepat maupun tindakan isolir (disable secret) oleh Admin.
                </p>
            </div>
            <x-ui.button variant="outline" size="sm" icon="banknote" :href="route('collectors.index')">
                Kelola Penagihan Collector
            </x-ui.button>
        </div>

        {{-- 3 Kartu Ringkas --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Invoice Menunggak</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900" x-text="items.length"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Total Nominal Tunggakan</p>
                <p class="mt-1.5 text-2xl font-bold text-red-600" x-text="window.formatRupiah(totalArrears)"></p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200 p-4 shadow-card">
                <p class="text-xs text-slate-500">Lewat Jatuh Tempo (Terlambat)</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600" x-text="items.filter(i => i.status === 'Terlambat').length + ' invoice'"></p>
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
                            <input type="text" x-model="search" @input="page = 1" placeholder="Cari invoice, pelanggan..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                        </div>
                        <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status</option>
                            <option value="Terlambat">Terlambat</option>
                            <option value="Belum Dibayar">Belum Dibayar</option>
                        </select>
                    </div>
                    <p class="text-xs text-slate-500">Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> tagihan</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">No. Invoice</th>
                    <th class="px-5 py-3.5">Pelanggan &amp; Langganan</th>
                    <th class="px-5 py-3.5">Periode &amp; Jatuh Tempo</th>
                    <th class="px-5 py-3.5">Total Tunggakan</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi Admin</th>
                </tr>
            </x-slot:head>

            <template x-for="inv in paginatedItems" :key="inv.invoice_number">
                <tr class="hover:bg-slate-50/80">
                    <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-semibold">
                        <a :href="'/billing/' + inv.invoice_number" class="text-navy-900 hover:text-brand-600" x-text="inv.invoice_number"></a>
                    </td>
                    <td class="px-5 py-3.5">
                        <a :href="'/customers/' + inv.customer_id" class="font-semibold text-slate-900 hover:text-brand-600" x-text="inv.customer_name"></a>
                        <p class="text-xs text-slate-500" x-text="inv.subscription_id + ' • ' + inv.package_name"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                        <p class="text-slate-800" x-text="inv.period"></p>
                        <p class="text-red-600 font-medium" x-text="'Tempo: ' + inv.due_date"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-bold text-red-600" x-text="window.formatRupiah(inv.total)"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="inv.status === 'Terlambat' ? 'bg-red-50 text-red-700 ring-1 ring-red-600/20' : 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20'"
                            x-text="inv.status"
                        ></span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="openQuickPay(inv)"
                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 cursor-pointer"
                            >
                                Lunaskan
                            </button>
                            <button
                                type="button"
                                @click="openIsolir(inv)"
                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 cursor-pointer"
                            >
                                Disable Secret
                            </button>
                        </div>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="6" class="p-6">
                    <x-ui.empty-state icon="circle-check" title="Tidak ada tunggakan" description="Seluruh tagihan pelanggan pada filter ini telah lunas." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Lunaskan --}}
        <x-ui.modal name="arrear-pay" title="Konfirmasi Pelunasan Tagihan" maxWidth="sm">
            <p class="text-sm text-slate-600">
                Catat pelunasan untuk <strong x-text="activeInv?.invoice_number"></strong> (<strong x-text="activeInv?.customer_name"></strong>) sebesar <strong class="text-emerald-700" x-text="window.formatRupiah(activeInv?.total || 0)"></strong>?
            </p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'arrear-pay')">Batal</x-ui.button>
                <x-ui.button variant="primary" icon="check" @click="confirmPay()">Ya, Lunaskan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Disable Secret --}}
        <x-ui.modal name="arrear-isolir" title="Konfirmasi Isolir (Disable Secret)" maxWidth="sm">
            <p class="text-sm text-slate-600">
                Nonaktifkan PPPoE secret milik <strong x-text="activeInv?.customer_name"></strong> (<span class="font-mono text-xs" x-text="activeInv?.subscription_id"></span>) karena menunggak?
            </p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'arrear-isolir')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="ban" @click="confirmIsolir()">Ya, Disable Secret</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('arrearsPage', (initialItems) => ({
                    items: initialItems,
                    search: '',
                    statusFilter: '',
                    page: 1,
                    perPage: 10,
                    activeInv: null,

                    get totalArrears() { return this.items.reduce((s, i) => s + Number(i.total), 0); },
                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(i => (!q || i.invoice_number.toLowerCase().includes(q) || i.customer_name.toLowerCase().includes(q)) && (!this.statusFilter || i.status === this.statusFilter));
                    },
                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openQuickPay(inv) { this.activeInv = inv; this.$dispatch('open-modal', 'arrear-pay'); },
                    openIsolir(inv) { this.activeInv = inv; this.$dispatch('open-modal', 'arrear-isolir'); },

                    async confirmPay() {
                        if (!this.activeInv) return;
                        try {
                            const res = await window.apiRequest(`/billing/${this.activeInv.invoice_number}/pay`, 'POST', {});
                            this.items = this.items.filter(i => i.invoice_number !== this.activeInv.invoice_number);
                            window.notify('success', 'Tunggakan Diproses', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Melunaskan', err.message);
                        }
                        this.$dispatch('close-modal', 'arrear-pay');
                    },

                    async confirmIsolir() {
                        if (!this.activeInv) return;
                        try {
                            const res = await window.apiRequest(`/finance/arrears/${this.activeInv.invoice_number}/isolir`, 'POST', {});
                            window.notify('warning', 'Secret Dinonaktifkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menjalankan Isolir', err.message);
                        }
                        this.$dispatch('close-modal', 'arrear-isolir');
                    },
                }));
            });
        </script>
    @endpush
@endsection
