@extends('layouts.app')

@section('title', 'Portal Pelanggan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Portal Pelanggan']]" />
@endsection

@section('content')
    @if (! $customer)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
            <p class="font-bold">Profil Pelanggan Belum Tertaut</p>
            <p class="mt-1 text-xs">
                Akun <strong>{{ $user->email }}</strong> belum terhubung ke data pelanggan manapun. Hubungi Customer Service atau Admin PT Jember Teknologi Solusi untuk menautkan akun Anda.
            </p>
        </div>
    @else
        <div
            x-data="{
                payModalOpen: {{ $errors->hasAny(['invoice_id', 'method', 'amount', 'reference']) ? 'true' : 'false' }},
                ticketModalOpen: {{ $errors->hasAny(['category', 'description']) ? 'true' : 'false' }},
                payInvoiceId: @js(old('invoice_id', '')),
                payInvoiceNumber: '',
                payAmount: @js(old('amount', 0)),
                openPayModal(id, number, total) {
                    this.payInvoiceId = id;
                    this.payInvoiceNumber = number;
                    this.payAmount = total;
                    this.payModalOpen = true;
                }
            }"
            class="space-y-6"
        >
            {{-- Header Profil Pelanggan --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="rounded-lg bg-navy-50 px-2.5 py-1 text-xs font-bold text-navy-900">
                                {{ $customer->code }}
                            </span>
                            @php
                                $statusVariant = match ($customer->status) {
                                    'Aktif' => 'success',
                                    'Isolir' => 'danger',
                                    default => 'neutral',
                                };
                            @endphp
                            <x-ui.badge :variant="$statusVariant" dot>{{ $customer->status }}</x-ui.badge>
                            <span class="text-xs text-slate-500">Bergabung {{ $customer->joined_at?->format('d M Y') ?? '-' }}</span>
                        </div>

                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                            Halo, {{ $customer->name }}
                        </h1>
                        <p class="flex items-center gap-1.5 text-xs text-slate-600">
                            <x-lucide-map-pin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            <span>{{ $customer->install_address ?: $customer->address }}</span>
                            @if ($customer->fat_code)
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-medium text-slate-700">{{ $customer->fat_code }}</span>
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.button variant="outline" icon="life-buoy" @click="ticketModalOpen = true">
                            Lapor Gangguan
                        </x-ui.button>
                        @php
                            $firstUnpaid = $customer->invoices->whereIn('status', ['Belum Dibayar', 'Terlambat'])->first();
                        @endphp
                        @if ($firstUnpaid)
                            <x-ui.button
                                variant="primary"
                                icon="send"
                                @click="openPayModal({{ $firstUnpaid->id }}, @js($firstUnpaid->invoice_number), {{ $firstUnpaid->total }})"
                            >
                                Bayar Tagihan
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Kartu Ringkasan --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-ui.stat-card
                    title="Layanan Aktif"
                    :value="$customer->subscriptions->where('status', 'Aktif')->count() . ' dari ' . $customer->subscriptions->count()"
                    icon="wifi"
                    color="navy"
                    subtitle="Langganan prabayar terdaftar"
                />
                <x-ui.stat-card
                    title="Tagihan Belum Lunas"
                    :value="'Rp ' . number_format($unpaidTotal, 0, ',', '.')"
                    icon="receipt"
                    :color="$unpaidTotal > 0 ? 'danger' : 'success'"
                    :subtitle="$unpaidTotal > 0 ? 'Segera selesaikan sebelum jatuh tempo' : 'Seluruh tagihan lunas'"
                />
                <x-ui.stat-card
                    title="Menunggu Verifikasi Admin"
                    :value="(string) $pendingCount"
                    icon="clock"
                    color="warning"
                    subtitle="Bukti bayar sedang dicek Admin"
                />
            </div>

            {{-- Layanan & Langganan Saya --}}
            <section id="layanan" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Layanan &amp; Langganan Internet Saya</h2>
                    <p class="text-xs text-slate-500">Jatuh tempo bulanan mengikuti tanggal pemasangan awal masing-masing layanan.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @forelse ($customer->subscriptions as $sub)
                        @php
                            $subBadge = match ($sub->status) {
                                'Aktif' => 'success',
                                'Suspend' => 'danger',
                                'Pending' => 'warning',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-mono font-semibold text-slate-500">{{ $sub->code }}</span>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $sub->package?->name ?? 'Paket Internet' }}</h3>
                                    <p class="text-xs text-slate-500">{{ $sub->location_label }}</p>
                                </div>
                                <x-ui.badge :variant="$subBadge" dot>{{ $sub->status }}</x-ui.badge>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 text-xs pt-2 border-t border-slate-200/70">
                                <div>
                                    <p class="text-slate-500">Username PPPoE</p>
                                    <p class="font-mono font-semibold text-slate-800">{{ $sub->pppoe_username }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Harga Final / Bulan</p>
                                    <p class="font-bold text-navy-900">Rp {{ number_format($sub->price, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Jatuh Tempo Rutin</p>
                                    <p class="font-semibold text-slate-800">Setiap Tanggal {{ $sub->billing_day }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Aktif Sampai</p>
                                    <p class="font-semibold text-slate-800">{{ $sub->end_date?->format('d M Y') ?? '-' }}</p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-2 py-6 text-center text-xs text-slate-500">
                            Belum ada layanan langganan terdaftar.
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Tagihan & Konfirmasi Pembayaran --}}
            <section id="tagihan" class="rounded-2xl border border-slate-200 bg-white shadow-card overflow-hidden">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Daftar Tagihan &amp; Invoice</h2>
                        <p class="text-xs text-slate-500">Klik Cetak untuk membuka invoice resmi atau Kirim Bukti untuk konfirmasi transfer.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">No. Invoice</th>
                                <th class="px-5 py-3">Layanan</th>
                                <th class="px-5 py-3">Periode</th>
                                <th class="px-5 py-3">Jatuh Tempo</th>
                                <th class="px-5 py-3">Total</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($customer->invoices as $inv)
                                @php
                                    $invVariant = match ($inv->status) {
                                        'Lunas' => 'success',
                                        'Menunggu Verifikasi' => 'warning',
                                        'Terlambat' => 'danger',
                                        default => 'info',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3 font-mono text-xs font-semibold text-navy-900">{{ $inv->invoice_number }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-700">{{ $inv->package_name }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $inv->period_label }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600">{{ $inv->due_date->format('d M Y') }}</td>
                                    <td class="px-5 py-3 text-xs font-bold text-slate-900">Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :variant="$invVariant" size="sm">{{ $inv->status }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-ui.button size="sm" variant="outline" icon="printer" :href="route('billing.show', $inv->invoice_number)">
                                                Detail
                                            </x-ui.button>
                                            @if (in_array($inv->status, ['Belum Dibayar', 'Terlambat'], true))
                                                <x-ui.button
                                                    size="sm"
                                                    variant="primary"
                                                    icon="send"
                                                    @click="openPayModal({{ $inv->id }}, @js($inv->invoice_number), {{ $inv->total }})"
                                                >
                                                    Bayar
                                                </x-ui.button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-xs text-slate-500">Belum ada tagihan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Tiket Gangguan Saya --}}
            <section id="tiket" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-card space-y-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Riwayat Tiket Gangguan</h2>
                        <p class="text-xs text-slate-500">Laporkan gangguan koneksi jika internet lambat atau terputus.</p>
                    </div>
                    <x-ui.button size="sm" variant="primary" icon="life-buoy" @click="ticketModalOpen = true">
                        Buat Tiket Baru
                    </x-ui.button>
                </div>

                <div class="space-y-3">
                    @forelse ($customer->tickets as $ticket)
                        @php
                            $tktVariant = match ($ticket->status) {
                                'Selesai', 'Ditutup' => 'success',
                                'Diproses' => 'info',
                                'Menunggu' => 'warning',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="rounded-xl border border-slate-200 p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-navy-900">{{ $ticket->code }}</span>
                                    <span class="text-xs font-semibold text-slate-800">{{ $ticket->category }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ui.badge :variant="$tktVariant" size="sm">{{ $ticket->status }}</x-ui.badge>
                                    <span class="text-[11px] text-slate-400">{{ $ticket->reported_at?->format('d M Y H:i') }}</span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600">{{ $ticket->description }}</p>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-slate-500">Belum ada riwayat laporan gangguan.</p>
                    @endforelse
                </div>
            </section>

            {{-- Modal Konfirmasi Pembayaran --}}
            <div x-show="payModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
                <div @click.outside="payModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Konfirmasi Pembayaran Tagihan</h3>
                            <p class="text-xs text-slate-500" x-text="'Invoice: ' + (payInvoiceNumber || '-')"></p>
                        </div>
                        <button type="button" @click="payModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 cursor-pointer">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>

                    @if (! empty($settings['bank_info']))
                        <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3 text-xs text-slate-700 whitespace-pre-line">
                            <p class="font-semibold text-brand-700 mb-1">Rekening Resmi PT Jember Teknologi Solusi:</p>{{ $settings['bank_info'] }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('portal.payments.store') }}" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="invoice_id" x-model="payInvoiceId">

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                            <select name="method" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="QRIS">QRIS</option>
                                <option value="E-Wallet">E-Wallet</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Transfer (Rp)</label>
                            <input type="number" name="amount" x-model="payAmount" required min="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Referensi / Nama Pengirim</label>
                            <input type="text" name="reference" value="{{ old('reference') }}" required placeholder="Contoh: TRF-BCA-1812-BUDI" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800" placeholder="Keterangan transfer...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button variant="outline" @click="payModalOpen = false">Batal</x-ui.button>
                            <x-ui.button type="submit" variant="primary" icon="send">Kirim Konfirmasi</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Lapor Gangguan --}}
            <div x-show="ticketModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
                <div @click.outside="ticketModalOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Buat Laporan Gangguan</h3>
                            <p class="text-xs text-slate-500">Tiket akan langsung masuk ke Customer Service &amp; NOC.</p>
                        </div>
                        <button type="button" @click="ticketModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 cursor-pointer">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('portal.tickets.store') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Layanan</label>
                            <select name="subscription_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                                @foreach ($customer->subscriptions as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->code }} — {{ $sub->package?->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Gangguan</label>
                            <select name="category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                                <option value="Tidak Ada Koneksi">Tidak Ada Koneksi (LOS / Mati)</option>
                                <option value="Internet Lambat">Internet Lambat / Putus-putus</option>
                                <option value="Gangguan Perangkat">Gangguan Perangkat Router/Modem</option>
                                <option value="Gangguan Kabel">Gangguan Kabel Dropcore</option>
                                <option value="Permintaan Bantuan Lainnya">Permintaan Bantuan Lainnya</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Keluhan</label>
                            <textarea name="description" rows="3" required placeholder="Contoh: Lampu indikator merah LOS menyala sejak pagi..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800">{{ old('description') }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <x-ui.button variant="outline" @click="ticketModalOpen = false">Batal</x-ui.button>
                            <x-ui.button type="submit" variant="primary" icon="send">Kirim Laporan</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
