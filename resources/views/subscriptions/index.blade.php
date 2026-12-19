@extends('layouts.app')

@section('title', 'Manajemen Langganan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Langganan'],
    ]" />
@endsection

@section('content')
    <div x-data="subscriptionsPage(@js($subscriptions), @js($customers), @js($packages))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Langganan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Layanan internet aktif per titik pemasangan. Satu pelanggan dapat memiliki lebih dari satu langganan.
                </p>
            </div>

            <x-ui.button variant="primary" icon="plus" @click="openCreate()">
                Tambah Langganan
            </x-ui.button>
        </div>

        {{-- Info Multi-Langganan --}}
        <x-ui.alert variant="info" title="Model Berbasis Langganan" dismissible>
            Contoh: <strong>Budi Santoso (CUST-001)</strong> memiliki 2 layanan terpisah (Rumah 30 Mbps &amp; Ruko 50 Mbps), dan <strong>CV Berkah Jaya (CUST-003)</strong> memiliki layanan Kantor serta Gudang.
        </x-ui.alert>

        {{-- Tabel Subscription --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="relative w-full sm:w-72">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input
                                type="text"
                                x-model="search"
                                @input="page = 1"
                                placeholder="Cari ID langganan, pelanggan, PPPoE..."
                                class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            />
                        </div>

                        <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Status</option>
                            <option value="Aktif">Aktif</option>
                            <option value="Pending">Pending</option>
                            <option value="Suspend">Suspend</option>
                            <option value="Berhenti">Berhenti</option>
                            <option value="Expired">Expired</option>
                        </select>

                        <select x-model="packageFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                            <option value="">Semua Paket</option>
                            @foreach ($packages as $pkg)
                                <option value="{{ $pkg['id'] }}">{{ $pkg['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <p class="text-xs text-slate-500">
                        Total: <span class="font-semibold text-slate-900" x-text="filteredItems.length"></span> layanan
                    </p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">ID Langganan</th>
                    <th class="px-5 py-3.5">Pelanggan &amp; Lokasi</th>
                    <th class="px-5 py-3.5">Paket Internet</th>
                    <th class="px-5 py-3.5">Periode Layanan</th>
                    <th class="px-5 py-3.5">Harga</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            <template x-for="sub in paginatedItems" :key="sub.id">
                <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="font-mono text-xs font-semibold text-navy-900" x-text="sub.id"></p>
                        <p class="font-mono text-[11px] text-slate-500" x-text="sub.pppoe_username"></p>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-2">
                            <a :href="'/customers/' + sub.customer_id" class="font-semibold text-slate-900 hover:text-brand-600" x-text="sub.customer_name"></a>
                            <span
                                x-show="countByCustomer(sub.customer_id) > 1"
                                class="rounded-md bg-navy-50 px-1.5 py-0.5 text-[10px] font-semibold text-navy-900"
                                x-text="countByCustomer(sub.customer_id) + ' layanan'"
                            ></span>
                        </div>
                        <p class="text-xs text-slate-500" x-text="sub.location_label"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <p class="text-xs font-semibold text-slate-800" x-text="sub.package_name"></p>
                        <p class="text-[11px] text-slate-500" x-text="sub.router_name"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                        <p x-text="'Mulai: ' + sub.start_date"></p>
                        <p x-text="'Akhir: ' + sub.end_date"></p>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-semibold text-slate-900" x-text="window.formatRupiah(sub.price)"></td>
                    <td class="px-5 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="statusBadgeClass(sub.status)"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(sub.status)"></span>
                            <span x-text="sub.status"></span>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                        <x-ui.dropdown align="right" width="w-52">
                            <x-slot:trigger>
                                <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 cursor-pointer">
                                    <x-lucide-more-vertical class="w-4 h-4" />
                                </button>
                            </x-slot:trigger>

                            <x-ui.dropdown-item icon="eye" @click="openDetail(sub)">Detail Langganan</x-ui.dropdown-item>
                            <x-ui.dropdown-item icon="package" @click="openChangePackage(sub)">Ubah Paket</x-ui.dropdown-item>
                            <x-ui.dropdown-item icon="calendar" @click="openRenew(sub)">Perpanjang Layanan</x-ui.dropdown-item>
                            <div class="my-1 border-t border-slate-100"></div>
                            <template x-if="sub.status !== 'Suspend'">
                                <x-ui.dropdown-item icon="pause-circle" variant="danger" @click="openSuspend(sub)">
                                    Suspend Layanan
                                </x-ui.dropdown-item>
                            </template>
                            <template x-if="sub.status === 'Suspend' || sub.status === 'Expired' || sub.status === 'Pending'">
                                <x-ui.dropdown-item icon="play-circle" @click="reactivate(sub)">
                                    Aktivasi Kembali
                                </x-ui.dropdown-item>
                            </template>
                        </x-ui.dropdown>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="7" class="p-6">
                    <x-ui.empty-state icon="wifi" title="Data langganan tidak ditemukan" description="Sesuaikan filter atau kata kunci pencarian Anda." />
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Tambah Langganan --}}
        <x-ui.modal name="sub-create" title="Tambah Langganan Baru" subtitle="Satu pelanggan dapat ditambahkan beberapa layanan terpisah." maxWidth="lg">
            <form id="sub-create-form" @submit.prevent="createSubscription()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Pelanggan <span class="text-red-500">*</span></label>
                        <select x-model="createForm.customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih pelanggan...</option>
                            <template x-for="c in customers" :key="c.id">
                                <option :value="c.id" x-text="c.id + ' — ' + c.name"></option>
                            </template>
                        </select>
                        <p x-show="errors.customer_id" x-text="errors.customer_id" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Paket Internet <span class="text-red-500">*</span></label>
                        <select x-model="createForm.package_id" @change="syncCreatePackagePrice()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih paket...</option>
                            <template x-for="p in packages" :key="p.id">
                                <option :value="p.id" x-text="p.name + ' (' + window.formatRupiah(p.price) + ')'"></option>
                            </template>
                        </select>
                        <p x-show="errors.package_id" x-text="errors.package_id" class="mt-1 text-xs text-red-600"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Label Lokasi Instalasi <span class="text-red-500">*</span></label>
                        <input type="text" x-model="createForm.location_label" placeholder="Contoh: Ruko Cabang Barat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.location_label" x-text="errors.location_label" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username PPPoE</label>
                        <input type="text" x-model="createForm.pppoe_username" placeholder="pelanggan.lokasi@jetsnet" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai</label>
                        <input type="date" x-model="createForm.start_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Berakhir</label>
                        <input type="date" x-model="createForm.end_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Harga (Rp)</label>
                        <input type="number" x-model.number="createForm.price" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'sub-create')">Batal</x-ui.button>
                <x-ui.button type="submit" form="sub-create-form" variant="primary" icon="check">Buat Langganan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail Langganan --}}
        <x-ui.modal name="sub-detail" title="Detail Layanan Langganan" maxWidth="md">
            <template x-if="activeItem">
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-semibold text-navy-900" x-text="activeItem.id"></span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(activeItem.status)" x-text="activeItem.status"></span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="activeItem.customer_name"></h3>
                        <p class="text-xs text-slate-500" x-text="activeItem.location_label"></p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                        <div><p class="text-slate-500">Paket</p><p class="font-semibold text-slate-900" x-text="activeItem.package_name"></p></div>
                        <div><p class="text-slate-500">Harga</p><p class="font-semibold text-slate-900" x-text="window.formatRupiah(activeItem.price) + '/bln'"></p></div>
                        <div><p class="text-slate-500">PPPoE</p><p class="font-mono font-semibold text-slate-900" x-text="activeItem.pppoe_username"></p></div>
                        <div><p class="text-slate-500">Router</p><p class="font-semibold text-slate-900" x-text="activeItem.router_name"></p></div>
                        <div><p class="text-slate-500">Mulai</p><p class="font-semibold text-slate-900" x-text="activeItem.start_date"></p></div>
                        <div><p class="text-slate-500">Berakhir</p><p class="font-semibold text-slate-900" x-text="activeItem.end_date"></p></div>
                    </div>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'sub-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Ubah Paket --}}
        <x-ui.modal name="sub-change-pkg" title="Ubah Paket Layanan" maxWidth="md">
            <div class="space-y-4">
                <p class="text-xs text-slate-500">Ubah paket untuk <strong class="text-slate-800" x-text="activeItem?.id + ' — ' + activeItem?.customer_name"></strong>.</p>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Paket Baru</label>
                    <select x-model="newPackageId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <template x-for="p in packages" :key="p.id">
                            <option :value="p.id" x-text="p.name + ' — ' + window.formatRupiah(p.price)"></option>
                        </template>
                    </select>
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'sub-change-pkg')">Batal</x-ui.button>
                <x-ui.button variant="primary" icon="check" @click="applyPackageChange()">Simpan Perubahan Paket</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Perpanjangan --}}
        <x-ui.modal name="sub-renew" title="Perpanjang Masa Aktif" maxWidth="sm">
            <div class="space-y-4">
                <p class="text-xs text-slate-600">Perpanjang layanan <strong x-text="activeItem?.id"></strong> (<span x-text="activeItem?.customer_name"></span>).</p>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Berakhir Baru</label>
                    <input type="date" x-model="renewDate" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'sub-renew')">Batal</x-ui.button>
                <x-ui.button variant="primary" icon="check" @click="applyRenew()">Perpanjang</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Suspend --}}
        <x-ui.modal name="sub-suspend" title="Konfirmasi Suspend Layanan" maxWidth="sm">
            <p class="text-sm text-slate-600">
                Suspend layanan <strong class="text-slate-900" x-text="activeItem?.id"></strong> milik <strong x-text="activeItem?.customer_name"></strong>? Status akan berubah menjadi Suspend.
            </p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'sub-suspend')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="pause-circle" @click="applySuspend()">Ya, Suspend</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('subscriptionsPage', (initialItems, customers, packages) => ({
                    items: initialItems,
                    customers,
                    packages,
                    search: '',
                    statusFilter: '',
                    packageFilter: '',
                    page: 1,
                    perPage: 6,
                    activeItem: null,
                    newPackageId: '',
                    renewDate: '2027-02-10',
                    errors: {},
                    createForm: { customer_id: '', package_id: '', location_label: '', pppoe_username: '', start_date: '{{ now()->format('Y-m-d') }}', end_date: '{{ now()->addMonth()->format('Y-m-d') }}', price: 0 },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(s => {
                            const matchQ = !q || s.id.toLowerCase().includes(q) || s.customer_name.toLowerCase().includes(q) || s.pppoe_username.toLowerCase().includes(q) || s.location_label.toLowerCase().includes(q);
                            const matchStatus = !this.statusFilter || s.status === this.statusFilter;
                            const matchPkg = !this.packageFilter || s.package_id === this.packageFilter;
                            return matchQ && matchStatus && matchPkg;
                        });
                    },

                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage));
                    },

                    get paginatedItems() {
                        const start = (this.page - 1) * this.perPage;
                        return this.filteredItems.slice(start, start + this.perPage);
                    },

                    countByCustomer(customerId) {
                        return this.items.filter(s => s.customer_id === customerId).length;
                    },

                    openCreate() {
                        this.errors = {};
                        this.createForm = { customer_id: '', package_id: '', location_label: '', pppoe_username: '', start_date: '{{ now()->format('Y-m-d') }}', end_date: '{{ now()->addMonth()->format('Y-m-d') }}', price: 0 };
                        this.$dispatch('open-modal', 'sub-create');
                    },

                    syncCreatePackagePrice() {
                        const pkg = this.packages.find(p => p.id === this.createForm.package_id);
                        if (pkg) this.createForm.price = pkg.price;
                    },

                    async createSubscription() {
                        this.errors = {};
                        if (!this.createForm.customer_id) this.errors.customer_id = 'Pilih pelanggan terlebih dahulu.';
                        if (!this.createForm.package_id) this.errors.package_id = 'Pilih paket internet.';
                        if (!this.createForm.location_label.trim()) this.errors.location_label = 'Label lokasi wajib diisi.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            const res = await window.apiRequest(@js(route('subscriptions.store')), 'POST', this.createForm);
                            this.items.unshift(res.item);
                            this.$dispatch('close-modal', 'sub-create');
                            window.notify('success', 'Langganan Ditambahkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menambah Langganan', err.message);
                        }
                    },

                    openDetail(sub) { this.activeItem = sub; this.$dispatch('open-modal', 'sub-detail'); },
                    openChangePackage(sub) { this.activeItem = sub; this.newPackageId = sub.package_id; this.$dispatch('open-modal', 'sub-change-pkg'); },
                    openRenew(sub) { this.activeItem = sub; this.renewDate = '{{ now()->addMonth()->format('Y-m-d') }}'; this.$dispatch('open-modal', 'sub-renew'); },
                    openSuspend(sub) { this.activeItem = sub; this.$dispatch('open-modal', 'sub-suspend'); },

                    async applyPackageChange() {
                        if (!this.activeItem) return;
                        try {
                            const res = await window.apiRequest(`/subscriptions/${this.activeItem.id}/change-package`, 'PATCH', {
                                package_id: this.newPackageId,
                            });
                            Object.assign(this.activeItem, res.item);
                            window.notify('success', 'Paket Diubah', res.message);
                            this.$dispatch('close-modal', 'sub-change-pkg');
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Paket', err.message);
                        }
                    },

                    async applyRenew() {
                        if (!this.activeItem) return;
                        try {
                            const res = await window.apiRequest(`/subscriptions/${this.activeItem.id}/renew`, 'PATCH', {
                                end_date: this.renewDate,
                            });
                            Object.assign(this.activeItem, res.item);
                            window.notify('success', 'Layanan Diperpanjang', res.message);
                            this.$dispatch('close-modal', 'sub-renew');
                        } catch (err) {
                            window.notify('error', 'Gagal Memperpanjang', err.message);
                        }
                    },

                    async applySuspend() {
                        if (!this.activeItem) return;
                        try {
                            const res = await window.apiRequest(`/subscriptions/${this.activeItem.id}/suspend`, 'PATCH');
                            Object.assign(this.activeItem, res.item);
                            window.notify('warning', 'Layanan Disuspend', res.message);
                            this.$dispatch('close-modal', 'sub-suspend');
                        } catch (err) {
                            window.notify('error', 'Gagal Suspend', err.message);
                        }
                    },

                    async reactivate(sub) {
                        try {
                            const res = await window.apiRequest(`/subscriptions/${sub.id}/reactivate`, 'PATCH');
                            Object.assign(sub, res.item);
                            window.notify('success', 'Layanan Diaktifkan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mengaktifkan', err.message);
                        }
                    },

                    statusBadgeClass(status) {
                        return {
                            'Aktif': 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                            'Pending': 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                            'Suspend': 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
                            'Berhenti': 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
                            'Expired': 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-600/20',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },

                    statusDotClass(status) {
                        return {
                            'Aktif': 'bg-emerald-500',
                            'Pending': 'bg-amber-500',
                            'Suspend': 'bg-red-500',
                            'Berhenti': 'bg-slate-500',
                            'Expired': 'bg-orange-500',
                        }[status] || 'bg-slate-500';
                    },
                }));
            });
        </script>
    @endpush
@endsection
