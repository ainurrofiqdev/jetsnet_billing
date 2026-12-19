@extends('layouts.app')

@section('title', 'Invoice & Periode Tagihan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Keuangan', 'url' => route('billing.index')],
        ['label' => 'Invoice'],
    ]" />
@endsection

@section('content')
    <div x-data="billingPage(@js($periods), @js($invoices), @js($subscriptions))" class="space-y-6">
        {{-- Header --}}
        <div class="no-print flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Invoice</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola tagihan prabayar per periode bulanan, bayar cepat, atau buka daftar invoice per pelanggan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" size="sm" icon="settings" :href="route('settings.index')">
                    Pengaturan Invoice
                </x-ui.button>
                <x-ui.button variant="outline" size="sm" icon="calendar-plus" @click="$dispatch('open-modal', 'period-generate')">
                    Generate Periode
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" @click="openCreate()">
                    Tambah Invoice
                </x-ui.button>
            </div>
        </div>

        {{-- Filter Tahun, Bulan, & Toggle Tampilan --}}
        <div class="no-print flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <select x-model="yearFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm font-medium text-slate-800">
                    <option value="">Semua Tahun</option>
                    <option value="2026">2026</option>
                    <option value="2025">2025</option>
                </select>
                <select x-model="monthFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm font-medium text-slate-800">
                    <option value="">Semua Bulan</option>
                    <option value="Desember">Desember</option>
                    <option value="November">November</option>
                </select>
            </div>

            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-xs">
                <button
                    type="button"
                    @click="viewMode = 'periods'"
                    :class="viewMode === 'periods' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                >
                    Per Periode
                </button>
                <button
                    type="button"
                    @click="viewMode = 'list'"
                    :class="viewMode === 'list' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer"
                >
                    Daftar Semua Invoice (<span x-text="items.length"></span>)
                </button>
            </div>
        </div>

        {{-- Tampilan 1: Kartu Periode Invoice (Seperti Referensi Gambar 2) --}}
        <div x-show="viewMode === 'periods'" class="space-y-4">
            <template x-for="(per, pIdx) in filteredPeriods" :key="per.id">
                <div class="rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 shadow-card space-y-5">
                    {{-- Header Periode --}}
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-700" x-text="pIdx + 1"></span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900" x-text="per.name"></h2>
                                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500">
                                    <x-lucide-calendar class="w-3.5 h-3.5" />
                                    <span x-text="per.date_label"></span>
                                </p>
                            </div>
                        </div>
                        <x-ui.badge variant="navy" size="sm">Prabayar</x-ui.badge>
                    </div>

                    {{-- 3 Kotak Status Periode --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Belum Bayar --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600 ring-1 ring-red-600/15 shrink-0">
                                    <x-lucide-alert-circle class="w-5 h-5" />
                                </span>
                                <div>
                                    <p class="text-xs text-slate-500">Belum Bayar</p>
                                    <p class="text-base font-bold text-slate-900">
                                        <span x-text="periodUnpaidCount(per.name)"></span> pelanggan
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="openQuickPayPeriod(per)"
                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
                            >
                                <x-lucide-zap class="w-3.5 h-3.5 text-amber-600" />
                                Bayar Cepat
                            </button>
                        </div>

                        {{-- Sudah Bayar --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/15 shrink-0">
                                    <x-lucide-circle-check class="w-5 h-5" />
                                </span>
                                <div>
                                    <p class="text-xs text-slate-500">Sudah Bayar</p>
                                    <p class="text-base font-bold text-slate-900">
                                        <span x-text="periodPaidCount(per.name)"></span> pelanggan
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="openPeriodDetail(per, 'Lunas')"
                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
                            >
                                <x-lucide-eye class="w-3.5 h-3.5" />
                                Lihat Detail
                            </button>
                        </div>

                        {{-- Pendapatan --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-600/15 shrink-0">
                                    <x-lucide-banknote class="w-5 h-5" />
                                </span>
                                <div>
                                    <p class="text-xs text-slate-500">Pendapatan</p>
                                    <p class="text-lg font-bold text-navy-950" x-text="window.formatRupiah(periodRevenue(per.name, per.revenue_total))"></p>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 pt-1">Total tagihan periode terbayar</p>
                        </div>
                    </div>

                    {{-- Footer Kartu Periode --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <div class="space-y-0.5">
                            <p>Dibuat: <span class="text-slate-700" x-text="per.created_at"></span></p>
                            <p>Diperbarui: <span class="text-slate-700" x-text="per.updated_at"></span></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button variant="outline" size="sm" icon="pencil" @click="openEditPeriod(per)">
                                Edit
                            </x-ui.button>
                            <x-ui.button variant="danger" size="sm" icon="trash-2" @click="confirmDeletePeriod(per)">
                                Hapus
                            </x-ui.button>
                            <x-ui.button variant="primary" size="sm" icon="eye" @click="openPeriodDetail(per, '')">
                                Detail
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="filteredPeriods.length === 0" x-cloak>
                <x-ui.empty-state icon="file-text" title="Belum ada periode invoice" description="Tambahkan periode atau buat invoice baru untuk memulai penagihan." />
            </div>
        </div>

        {{-- Tampilan 2: Daftar Semua Invoice --}}
        <div x-show="viewMode === 'list'" x-cloak>
            <x-ui.data-table>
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
                                    placeholder="Cari no. invoice, pelanggan, langganan..."
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                />
                            </div>

                            <select x-model="periodFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Periode</option>
                                <option value="Desember 2026">Desember 2026</option>
                                <option value="November 2026">November 2026</option>
                            </select>

                            <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Status</option>
                                <option value="Belum Dibayar">Belum Dibayar</option>
                                <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                                <option value="Lunas">Lunas</option>
                                <option value="Terlambat">Terlambat</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>

                        <p class="text-xs text-slate-500">
                            Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> invoice
                        </p>
                    </div>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Nomor Invoice</th>
                        <th class="px-5 py-3.5">Pelanggan</th>
                        <th class="px-5 py-3.5">Langganan</th>
                        <th class="px-5 py-3.5">Periode</th>
                        <th class="px-5 py-3.5">Jatuh Tempo</th>
                        <th class="px-5 py-3.5">Total Tagihan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </x-slot:head>

                <template x-for="inv in paginatedItems" :key="inv.invoice_number">
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <a :href="'/billing/' + inv.invoice_number" class="font-mono text-xs font-semibold text-navy-900 hover:text-brand-600" x-text="inv.invoice_number"></a>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-900" x-text="inv.customer_name"></p>
                            <p class="text-xs text-slate-500" x-text="inv.customer_id"></p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <p class="font-mono text-xs text-slate-800" x-text="inv.subscription_id"></p>
                            <p class="text-[11px] text-slate-500" x-text="inv.package_name"></p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-700" x-text="inv.period"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-700" x-text="inv.due_date"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs font-bold text-slate-900" x-text="window.formatRupiah(inv.total)"></td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(inv.status)">
                                <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(inv.status)"></span>
                                <span x-text="inv.status"></span>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    x-show="inv.status !== 'Lunas' && inv.status !== 'Dibatalkan'"
                                    @click="markPaid(inv)"
                                    class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700 cursor-pointer"
                                >
                                    Bayar
                                </button>
                                <button type="button" @click="openPreview(inv)" class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-700 hover:bg-slate-50 cursor-pointer" title="Preview">
                                    <x-lucide-eye class="w-3.5 h-3.5" />
                                </button>
                                <a :href="'/billing/' + inv.invoice_number" class="rounded-lg border border-slate-200 bg-white p-1.5 text-navy-900 hover:bg-navy-50" title="Detail & Cetak">
                                    <x-lucide-printer class="w-3.5 h-3.5" />
                                </a>
                            </div>
                        </td>
                    </tr>
                </template>

                <tr x-show="filteredItems.length === 0" x-cloak>
                    <td colspan="8" class="p-6">
                        <x-ui.empty-state icon="file-text" title="Invoice tidak ditemukan" description="Sesuaikan filter periode, status, atau pencarian nomor invoice." />
                    </td>
                </tr>

                <x-slot:footer>
                    <x-ui.client-pagination />
                </x-slot:footer>
            </x-ui.data-table>
        </div>

        {{-- Modal Bayar Cepat Periode --}}
        <x-ui.modal name="quick-pay-period" title="Bayar Cepat Tagihan Periode" maxWidth="lg">
            <div class="space-y-3">
                <p class="text-xs text-slate-500">Daftar tagihan yang belum lunas pada periode <strong x-text="quickPayPeriodName"></strong>. Klik <strong>Lunaskan</strong> untuk simulasi pembayaran.</p>
                <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 max-h-80 overflow-y-auto">
                    <template x-for="inv in quickPayList" :key="inv.invoice_number">
                        <div class="flex items-center justify-between gap-3 px-4 py-3 text-xs">
                            <div>
                                <p class="font-semibold text-slate-900" x-text="inv.customer_name"></p>
                                <p class="font-mono text-slate-500" x-text="inv.invoice_number + ' • Jatuh tempo ' + inv.due_date"></p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-navy-900" x-text="window.formatRupiah(inv.total)"></span>
                                <x-ui.button size="sm" variant="primary" @click="markPaid(inv)">
                                    Lunaskan
                                </x-ui.button>
                            </div>
                        </div>
                    </template>
                    <div x-show="quickPayList.length === 0" class="p-6 text-center text-xs text-emerald-700 font-medium">
                        Semua tagihan pada periode ini sudah lunas.
                    </div>
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'quick-pay-period')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Generate Periode Tagihan --}}
        <x-ui.modal name="period-generate" title="Generate Tagihan Periode Prabayar" subtitle="Terbitkan tagihan bulanan otomatis untuk seluruh langganan aktif (jatuh tempo mengikuti tanggal pasang awal)." maxWidth="sm">
            <form id="period-generate-form" @submit.prevent="generatePeriod()" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Bulan</label>
                        <select x-model.number="genForm.month" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (['1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April', '5' => 'Mei', '6' => 'Juni', '7' => 'Juli', '8' => 'Agustus', '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'] as $mNum => $mName)
                                <option value="{{ $mNum }}">{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tahun</label>
                        <input type="number" x-model.number="genForm.year" min="2024" max="2035" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'period-generate')">Batal</x-ui.button>
                <x-ui.button type="submit" form="period-generate-form" variant="primary" icon="check">Proses Generate</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Tambah Invoice --}}
        <x-ui.modal name="invoice-create" title="Buat Tagihan / Invoice Baru" maxWidth="lg">
            <form id="invoice-create-form" @submit.prevent="createInvoice()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Langganan <span class="text-red-500">*</span></label>
                    <select x-model="form.subscription_id" @change="syncSubPrice()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih layanan pelanggan...</option>
                        <template x-for="s in subscriptions" :key="s.id">
                            <option :value="s.id" x-text="s.id + ' — ' + s.customer_name + ' (' + s.package_name + ')'"></option>
                        </template>
                    </select>
                    <p x-show="errors.subscription_id" x-text="errors.subscription_id" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Periode Tagihan</label>
                        <input type="text" x-model="form.period" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jatuh Tempo</label>
                        <input type="date" x-model="form.due_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Total Tagihan (Rp)</label>
                        <input type="number" x-model.number="form.total" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'invoice-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="invoice-create-form" variant="primary" icon="check">Terbitkan Invoice</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Edit Periode --}}
        <x-ui.modal name="period-edit" title="Edit Nama Periode" maxWidth="sm">
            <div class="space-y-3">
                <label class="block text-sm font-medium text-slate-700">Nama Periode</label>
                <input type="text" x-model="editPeriodName" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'period-edit')">Batal</x-ui.button>
                <x-ui.button variant="primary" icon="check" @click="savePeriodEdit()">Simpan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Hapus Periode --}}
        <x-ui.modal name="period-delete" title="Hapus Periode Invoice" maxWidth="sm">
            <p class="text-sm text-slate-600">Yakin ingin menghapus periode <strong x-text="deletingPeriod?.name"></strong> dari tampilan?</p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'period-delete')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" @click="deletePeriod()">Ya, Hapus</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Preview Invoice Cepat --}}
        <x-ui.modal name="invoice-preview" title="Preview Invoice" maxWidth="xl">
            <template x-if="previewItem">
                <div class="space-y-4 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
                        <div>
                            <p class="text-base font-bold text-navy-900">PT JetsNet Nusantara</p>
                            <p class="text-xs text-slate-500">Jl. Raya Cikarang – Cibarusah No. 45, Bekasi</p>
                        </div>
                        <div class="text-right">
                            <p class="font-mono text-sm font-bold text-navy-900" x-text="previewItem.invoice_number"></p>
                            <p class="text-xs text-slate-500" x-text="'Jatuh Tempo: ' + previewItem.due_date"></p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Deskripsi Item</th>
                                    <th class="px-4 py-2.5 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(line, idx) in previewItem.items" :key="idx">
                                    <tr>
                                        <td class="px-4 py-2.5 text-slate-800" x-text="line.description"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-slate-900" x-text="window.formatRupiah(line.unit_price * line.qty)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="bg-slate-50 font-bold">
                                <tr>
                                    <td class="px-4 py-2.5 text-right text-slate-700">Total Tagihan</td>
                                    <td class="px-4 py-2.5 text-right text-sm text-navy-900" x-text="window.formatRupiah(previewItem.total)"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </template>

            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'invoice-preview')">Tutup</x-ui.button>
                <a
                    x-show="previewItem"
                    :href="'/billing/' + (previewItem?.invoice_number || '')"
                    class="inline-flex items-center gap-2 rounded-lg bg-navy-900 px-4 py-2 text-sm font-medium text-white hover:bg-navy-800"
                >
                    <x-lucide-printer class="w-4 h-4" />
                    Buka Halaman Cetak
                </a>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('billingPage', (periods, initialItems, subscriptions) => ({
                    periods,
                    items: initialItems,
                    subscriptions,
                    viewMode: 'periods',
                    yearFilter: '{{ now()->format('Y') }}',
                    monthFilter: '',
                    search: '',
                    periodFilter: '',
                    statusFilter: '',
                    page: 1,
                    perPage: 6,
                    previewItem: null,
                    quickPayPeriodName: '',
                    editingPeriod: null,
                    editPeriodName: '',
                    deletingPeriod: null,
                    errors: {},
                    genForm: { month: {{ (int) now()->format('n') }}, year: {{ (int) now()->format('Y') }} },
                    form: { subscription_id: '', period: '{{ now()->translatedFormat('F Y') }}', due_date: '{{ now()->addDays(7)->format('Y-m-d') }}', total: 0 },

                    get filteredPeriods() {
                        return this.periods.filter(p => (!this.yearFilter || p.year === this.yearFilter) && (!this.monthFilter || p.month === this.monthFilter));
                    },

                    get quickPayList() {
                        return this.items.filter(i => i.period === this.quickPayPeriodName && i.status !== 'Lunas' && i.status !== 'Dibatalkan');
                    },

                    periodUnpaidCount(periodName) {
                        const list = this.items.filter(i => i.period === periodName);
                        return list.filter(i => i.status !== 'Lunas' && i.status !== 'Dibatalkan').length;
                    },

                    periodPaidCount(periodName) {
                        const list = this.items.filter(i => i.period === periodName);
                        return list.filter(i => i.status === 'Lunas').length;
                    },

                    periodRevenue(periodName, fallback) {
                        const list = this.items.filter(i => i.period === periodName);
                        if (list.length === 0) return fallback || 0;
                        return list.filter(i => i.status === 'Lunas').reduce((s, i) => s + Number(i.total), 0);
                    },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(inv => {
                            const matchQ = !q || inv.invoice_number.toLowerCase().includes(q) || inv.customer_name.toLowerCase().includes(q) || inv.subscription_id.toLowerCase().includes(q);
                            const matchPeriod = !this.periodFilter || inv.period === this.periodFilter;
                            const matchStatus = !this.statusFilter || inv.status === this.statusFilter;
                            return matchQ && matchPeriod && matchStatus;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    openQuickPayPeriod(per) {
                        this.quickPayPeriodName = per.name;
                        this.$dispatch('open-modal', 'quick-pay-period');
                    },

                    openPeriodDetail(per, status) {
                        this.periodFilter = per.name;
                        this.statusFilter = status;
                        this.page = 1;
                        this.viewMode = 'list';
                    },

                    async markPaid(inv) {
                        try {
                            const res = await window.apiRequest(`/billing/${inv.invoice_number}/pay`, 'POST', {});
                            inv.status = res.status;
                            window.notify('success', 'Pembayaran Dicatat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Memproses Pembayaran', err.message);
                        }
                    },

                    openEditPeriod(per) {
                        this.editingPeriod = per;
                        this.editPeriodName = per.name;
                        this.$dispatch('open-modal', 'period-edit');
                    },

                    async savePeriodEdit() {
                        if (!this.editingPeriod || !this.editPeriodName.trim()) return;
                        try {
                            const res = await window.apiRequest(`/billing/periods/${this.editingPeriod.id}`, 'PUT', {
                                name: this.editPeriodName.trim(),
                            });
                            this.editingPeriod.name = res.name;
                            window.notify('success', 'Periode Diperbarui', res.message);
                            this.$dispatch('close-modal', 'period-edit');
                        } catch (err) {
                            window.notify('error', 'Gagal Memperbarui Periode', err.message);
                        }
                    },

                    confirmDeletePeriod(per) { this.deletingPeriod = per; this.$dispatch('open-modal', 'period-delete'); },

                    async deletePeriod() {
                        if (!this.deletingPeriod) return;
                        try {
                            const res = await window.apiRequest(`/billing/periods/${this.deletingPeriod.id}`, 'DELETE');
                            this.periods = this.periods.filter(p => p.id !== this.deletingPeriod.id);
                            window.notify('warning', 'Periode Dihapus', res.message);
                            this.$dispatch('close-modal', 'period-delete');
                        } catch (err) {
                            this.$dispatch('close-modal', 'period-delete');
                            window.notify('error', 'Tidak Dapat Menghapus', err.message);
                        }
                    },

                    async generatePeriod() {
                        try {
                            const res = await window.apiRequest(@js(route('billing.periods.generate')), 'POST', this.genForm);
                            this.$dispatch('close-modal', 'period-generate');
                            window.notify('success', 'Periode Selesai Diproses', res.message);
                            setTimeout(() => window.location.reload(), 600);
                        } catch (err) {
                            window.notify('error', 'Gagal Generate Periode', err.message);
                        }
                    },

                    openCreate() {
                        this.errors = {};
                        this.form = { subscription_id: '', period: '{{ now()->translatedFormat('F Y') }}', due_date: '{{ now()->addDays(7)->format('Y-m-d') }}', total: 0 };
                        this.$dispatch('open-modal', 'invoice-create');
                    },

                    syncSubPrice() {
                        const sub = this.subscriptions.find(s => s.id === this.form.subscription_id);
                        if (sub) this.form.total = sub.price;
                    },

                    async createInvoice() {
                        this.errors = {};
                        if (!this.form.subscription_id) {
                            this.errors.subscription_id = 'Pilih layanan langganan terlebih dahulu.';
                            return;
                        }
                        try {
                            const res = await window.apiRequest(@js(route('billing.store')), 'POST', this.form);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'invoice-create');
                            window.notify('success', 'Invoice Diterbitkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menerbitkan Invoice', err.message);
                        }
                    },

                    openPreview(inv) { this.previewItem = inv; this.$dispatch('open-modal', 'invoice-preview'); },

                    statusBadgeClass(status) {
                        return {
                            'Lunas': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                            'Menunggu Verifikasi': 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                            'Belum Dibayar': 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20',
                            'Terlambat': 'bg-red-50 text-red-700 ring-1 ring-red-600/20',
                            'Dibatalkan': 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/15',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },

                    statusDotClass(status) {
                        return {
                            'Lunas': 'bg-emerald-500',
                            'Menunggu Verifikasi': 'bg-amber-500',
                            'Belum Dibayar': 'bg-blue-500',
                            'Terlambat': 'bg-red-500',
                            'Dibatalkan': 'bg-slate-400',
                        }[status] || 'bg-slate-400';
                    },
                }));
            });
        </script>
    @endpush
@endsection
