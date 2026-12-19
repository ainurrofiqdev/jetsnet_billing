@extends('layouts.app')

@section('title', 'Detail Pelanggan — ' . $customer['name'])

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Pelanggan', 'url' => route('customers.index')],
        ['label' => $customer['id'] . ' — ' . $customer['name']],
    ]" />
@endsection

@section('content')
    @php
        $custVariant = match ($customer['status']) {
            'Aktif' => 'success',
            'Suspend', 'Isolir' => 'danger',
            'Pending' => 'warning',
            default => 'neutral',
        };
    @endphp

    <div
        x-data="{
            customer: @js($customer),
            editForm: @js($customer),
            async saveProfile() {
                try {
                    const res = await window.apiRequest(`/customers/${this.customer.id}`, 'PUT', this.editForm);
                    this.customer = res.item;
                    this.editForm = { ...res.item };
                    this.$dispatch('close-modal', 'edit-customer-detail');
                    window.notify('success', 'Profil Diperbarui', res.message);
                } catch (err) {
                    window.notify('error', 'Gagal Menyimpan', err.message);
                }
            }
        }"
        class="space-y-6"
    >
        {{-- Header Profil --}}
        <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 shadow-card">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-navy-900 text-base font-bold text-white">
                        {{ collect(explode(' ', $customer['name']))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-xl font-bold text-slate-900" x-text="customer.name"></h1>
                            <x-ui.badge :variant="$custVariant" dot>{{ $customer['status'] }}</x-ui.badge>
                            <x-ui.badge variant="navy">{{ $customer['type'] }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">
                            <span class="font-mono font-semibold text-slate-700">{{ $customer['id'] }}</span>
                            &bull; Bergabung {{ $customer['joined_at'] }}
                            &bull; {{ count($subscriptions) }} Langganan
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button variant="outline" size="sm" icon="arrow-left" :href="route('customers.index')">
                        Kembali
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" icon="pencil" @click="$dispatch('open-modal', 'edit-customer-detail')">
                        Edit Pelanggan
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- 6 Tab Detail Pelanggan --}}
        <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 shadow-card">
            <x-ui.tabs
                :tabs="[
                    ['id' => 'pribadi', 'label' => 'Informasi Pribadi', 'icon' => 'user'],
                    ['id' => 'alamat', 'label' => 'Alamat Instalasi', 'icon' => 'map-pin'],
                    ['id' => 'subscription', 'label' => 'Langganan', 'icon' => 'wifi', 'badge' => count($subscriptions)],
                    ['id' => 'tagihan', 'label' => 'Tagihan', 'icon' => 'file-text', 'badge' => count($invoices)],
                    ['id' => 'pembayaran', 'label' => 'Pembayaran', 'icon' => 'credit-card', 'badge' => count($payments)],
                    ['id' => 'riwayat', 'label' => 'Riwayat Aktivitas', 'icon' => 'history'],
                ]"
                default="pribadi"
            >
                {{-- Tab 1: Informasi Pribadi --}}
                <x-ui.tab-panel id="pribadi">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Nama Lengkap / Badan</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="customer.name"></p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Nomor Identitas (NIK / NPWP)</p>
                            <p class="mt-1 font-mono text-sm font-semibold text-slate-900" x-text="customer.nik"></p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Tipe Pelanggan</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="customer.type"></p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Nomor Telepon / WhatsApp</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="customer.phone"></p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Alamat Email</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="customer.email"></p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <p class="text-xs text-slate-500">Alamat Domisili</p>
                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="customer.address"></p>
                        </div>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 2: Alamat Instalasi --}}
                <x-ui.tab-panel id="alamat">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                            <div class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                                <x-lucide-map-pin class="w-4 h-4 text-brand-600" />
                                Lokasi Pemasangan Perangkat
                            </div>
                            <p class="text-sm text-slate-700" x-text="customer.install_address"></p>
                            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs">
                                <div>
                                    <p class="text-slate-500">Koordinat GPS</p>
                                    <p class="font-mono font-semibold text-slate-800 mt-0.5">{{ $customer['coordinates'] }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Titik FAT / Port</p>
                                    <p class="font-mono font-semibold text-navy-900 mt-0.5">{{ $customer['fat_code'] }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 flex flex-col items-center justify-center text-center">
                            <x-lucide-navigation class="w-8 h-8 text-navy-900/60" />
                            <p class="mt-2 text-sm font-semibold text-slate-800">Titik Pemetaan Jaringan</p>
                            <p class="mt-1 text-xs text-slate-500">Koordinat {{ $customer['coordinates'] }} terhubung ke {{ $customer['fat_code'] }}.</p>
                        </div>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 3: Subscription (Multi-subscription) --}}
                <x-ui.tab-panel id="subscription">
                    <div class="space-y-4 pt-2">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs text-slate-500">
                                Daftar layanan berlangganan milik <strong>{{ $customer['name'] }}</strong> (mendukung lebih dari 1 langganan).
                            </p>
                            <x-ui.button variant="outline" size="sm" icon="external-link" :href="route('subscriptions.index')">
                                Kelola Semua Langganan
                            </x-ui.button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @forelse ($subscriptions as $sub)
                                @php
                                    $subVariant = match ($sub['status']) {
                                        'Aktif' => 'success',
                                        'Suspend' => 'danger',
                                        'Pending' => 'warning',
                                        'Expired' => 'danger',
                                        default => 'neutral',
                                    };
                                @endphp
                                <div class="rounded-xl border border-slate-200 p-4 space-y-3 hover:border-navy-200 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-mono text-xs font-semibold text-navy-900">{{ $sub['id'] }}</p>
                                            <h3 class="text-sm font-bold text-slate-900 mt-0.5">{{ $sub['package_name'] }}</h3>
                                            <p class="text-xs text-slate-500">{{ $sub['location_label'] }}</p>
                                        </div>
                                        <x-ui.badge :variant="$subVariant" dot>{{ $sub['status'] }}</x-ui.badge>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-xs">
                                        <div>
                                            <p class="text-slate-500">PPPoE Secret</p>
                                            <p class="font-mono font-medium text-slate-800">{{ $sub['pppoe_username'] }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Router</p>
                                            <p class="font-medium text-slate-800">{{ $sub['router_name'] }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Harga Bulanan</p>
                                            <p class="font-semibold text-slate-900">Rp {{ number_format($sub['price'], 0, ',', '.') }}</p>
                                        </div>
                                        <div>
                                            <p class="text-slate-500">Masa Aktif s.d.</p>
                                            <p class="font-medium text-slate-800">{{ $sub['end_date'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="md:col-span-2">
                                    <x-ui.empty-state icon="wifi" title="Belum ada langganan" description="Pelanggan ini belum memiliki layanan aktif." />
                                </div>
                            @endforelse
                        </div>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 4: Tagihan --}}
                <x-ui.tab-panel id="tagihan">
                    <div class="overflow-x-auto pt-2">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">No. Invoice</th>
                                    <th class="px-4 py-3">Langganan</th>
                                    <th class="px-4 py-3">Periode</th>
                                    <th class="px-4 py-3">Jatuh Tempo</th>
                                    <th class="px-4 py-3">Total</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($invoices as $inv)
                                    @php
                                        $invVariant = match ($inv['status']) {
                                            'Lunas' => 'success',
                                            'Terlambat' => 'danger',
                                            'Menunggu Verifikasi' => 'warning',
                                            'Belum Dibayar' => 'info',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-mono text-xs font-semibold">
                                            <a href="{{ route('billing.show', $inv['invoice_number']) }}" class="text-navy-900 hover:text-brand-600">
                                                {{ $inv['invoice_number'] }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ $inv['subscription_id'] }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $inv['period'] }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $inv['due_date'] }}</td>
                                        <td class="px-4 py-3 text-xs font-semibold text-slate-900">Rp {{ number_format($inv['total'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3"><x-ui.badge :variant="$invVariant" dot>{{ $inv['status'] }}</x-ui.badge></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="p-6 text-center text-xs text-slate-500">Belum ada riwayat tagihan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 5: Pembayaran --}}
                <x-ui.tab-panel id="pembayaran">
                    <div class="overflow-x-auto pt-2">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">ID Pembayaran</th>
                                    <th class="px-4 py-3">Invoice</th>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Metode</th>
                                    <th class="px-4 py-3">Jumlah</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($payments as $pay)
                                    @php
                                        $payVariant = match ($pay['status']) {
                                            'Terverifikasi' => 'success',
                                            'Ditolak' => 'danger',
                                            default => 'warning',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-navy-900">{{ $pay['id'] }}</td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $pay['invoice_number'] }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $pay['paid_at'] }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-700">{{ $pay['method'] }}</td>
                                        <td class="px-4 py-3 text-xs font-semibold text-slate-900">Rp {{ number_format($pay['amount'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3"><x-ui.badge :variant="$payVariant" dot>{{ $pay['status'] }}</x-ui.badge></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="p-6 text-center text-xs text-slate-500">Belum ada pembayaran tercatat.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 6: Riwayat Aktivitas --}}
                <x-ui.tab-panel id="riwayat">
                    <div class="space-y-4 pt-2">
                        @foreach ($activities as $act)
                            <div class="flex gap-3.5 border-l-2 border-navy-200 pl-4 pb-1">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $act['title'] }}</p>
                                        <span class="text-xs text-slate-400">&bull; {{ $act['time'] }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-600">{{ $act['detail'] }}</p>
                                    <p class="mt-1 text-[11px] font-medium text-navy-700">Oleh: {{ $act['actor'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.tab-panel>
            </x-ui.tabs>
        </div>

        {{-- Modal Edit Pelanggan --}}
        <x-ui.modal name="edit-customer-detail" title="Edit Informasi Pelanggan" maxWidth="lg">
            <form id="edit-customer-detail-form" @submit.prevent="saveProfile()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pelanggan</label>
                        <input type="text" x-model="editForm.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Telepon</label>
                        <input type="text" x-model="editForm.phone" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" x-model="editForm.email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">NIK / NPWP</label>
                        <input type="text" x-model="editForm.nik" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Instalasi</label>
                    <textarea rows="2" x-model="editForm.install_address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </form>

            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'edit-customer-detail')">Batal</x-ui.button>
                <x-ui.button type="submit" form="edit-customer-detail-form" variant="primary" icon="check">Simpan Perubahan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
