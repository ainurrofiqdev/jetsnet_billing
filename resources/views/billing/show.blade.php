@extends('layouts.app')

@section('title', 'Invoice ' . $invoice['invoice_number'])

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Tagihan', 'url' => route('billing.index')],
        ['label' => $invoice['invoice_number']],
    ]" />
@endsection

@section('content')
    <div
        x-data="{ status: @js($invoice['status']) }"
        class="space-y-5"
    >
        {{-- Bar Aksi (Tersembunyi saat Print) --}}
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
            <x-ui.button variant="outline" size="sm" icon="arrow-left" :href="route('billing.index')">
                Kembali ke Tagihan
            </x-ui.button>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button
                    x-show="status !== 'Lunas'"
                    variant="outline"
                    size="sm"
                    icon="circle-check"
                    @click="status = 'Lunas'; notify('success', 'Status Diperbarui', 'Invoice {{ $invoice['invoice_number'] }} ditandai Lunas (simulasi).')"
                >
                    Tandai Lunas (Simulasi)
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="printer" onclick="window.print()">
                    Cetak Invoice
                </x-ui.button>
            </div>
        </div>

        {{-- Lembar Invoice Profesional --}}
        <div class="rounded-2xl bg-white border border-slate-200 p-6 sm:p-10 shadow-card max-w-4xl mx-auto">
            {{-- Kop Perusahaan --}}
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-6 border-b border-slate-200 pb-6">
                <div class="flex items-start gap-3.5">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-navy-900 text-white">
                        <x-lucide-wifi class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-navy-950">{{ $settings['company_name'] }}</h1>
                        <p class="text-xs text-slate-500">{{ $settings['tagline'] }}</p>
                        <p class="mt-1 text-xs text-slate-600">{{ $settings['address'] }}</p>
                        <p class="text-xs text-slate-500">Telp: {{ $settings['phone'] }} &bull; Email: {{ $settings['billing_email'] }}</p>
                    </div>
                </div>

                <div class="sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">INVOICE TAGIHAN</p>
                    <p class="mt-1 font-mono text-xl font-bold text-navy-900">{{ $invoice['invoice_number'] }}</p>
                    <div class="mt-2">
                        <span
                            class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
                            :class="{
                                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20': status === 'Lunas',
                                'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20': status === 'Menunggu Verifikasi',
                                'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20': status === 'Belum Dibayar',
                                'bg-red-50 text-red-700 ring-1 ring-red-600/20': status === 'Terlambat',
                                'bg-slate-100 text-slate-600 ring-1 ring-slate-500/15': status === 'Dibatalkan',
                            }"
                            x-text="status"
                        ></span>
                    </div>
                </div>
            </div>

            {{-- Info Pelanggan & Ringkasan Tanggal --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-6 border-b border-slate-200 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ditagihkan Kepada</p>
                    <p class="mt-1.5 text-base font-bold text-slate-900">{{ $invoice['customer_name'] }}</p>
                    <p class="text-xs text-slate-500 font-mono">{{ $invoice['customer_id'] }} &bull; {{ $invoice['subscription_id'] }}</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $invoice['customer_address'] }}</p>
                    <p class="text-xs text-slate-600">Telp: {{ $invoice['customer_phone'] }}</p>
                </div>

                <div class="sm:text-right space-y-1.5 text-xs">
                    <div class="flex sm:justify-end gap-4">
                        <span class="text-slate-500">Paket Layanan:</span>
                        <span class="font-semibold text-slate-900">{{ $invoice['package_name'] }}</span>
                    </div>
                    <div class="flex sm:justify-end gap-4">
                        <span class="text-slate-500">Periode Tagihan:</span>
                        <span class="font-semibold text-slate-900">{{ $invoice['period'] }}</span>
                    </div>
                    <div class="flex sm:justify-end gap-4">
                        <span class="text-slate-500">Tanggal Terbit:</span>
                        <span class="font-semibold text-slate-900">{{ $invoice['issued_at'] }}</span>
                    </div>
                    <div class="flex sm:justify-end gap-4">
                        <span class="text-slate-500">Jatuh Tempo:</span>
                        <span class="font-bold text-red-600">{{ $invoice['due_date'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Tabel Rincian Tagihan --}}
            <div class="py-6">
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Deskripsi Layanan</th>
                                <th class="px-4 py-3 text-center">Qty</th>
                                <th class="px-4 py-3 text-right">Harga Satuan</th>
                                <th class="px-4 py-3 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($invoice['items'] as $line)
                                <tr>
                                    <td class="px-4 py-3.5 text-slate-800 font-medium">{{ $line['description'] }}</td>
                                    <td class="px-4 py-3.5 text-center text-slate-600">{{ $line['qty'] }}</td>
                                    <td class="px-4 py-3.5 text-right text-slate-600">Rp {{ number_format($line['unit_price'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3.5 text-right font-semibold text-slate-900">Rp {{ number_format($line['unit_price'] * $line['qty'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Total --}}
                <div class="mt-5 flex justify-end">
                    <div class="w-full sm:w-72 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($invoice['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Diskon</span>
                            <span>- Rp {{ number_format($invoice['discount'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2.5 text-base font-bold text-navy-950">
                            <span>Total Tagihan</span>
                            <span>Rp {{ number_format($invoice['total'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Instruksi Pembayaran --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
                <div>
                    <p class="font-semibold text-slate-900 mb-1">Instruksi Pembayaran Transfer</p>
                    <p class="whitespace-pre-line leading-relaxed">{{ $settings['bank_info'] }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-900 mb-1">Catatan</p>
                    <p class="leading-relaxed">{{ $settings['invoice_footer'] }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
