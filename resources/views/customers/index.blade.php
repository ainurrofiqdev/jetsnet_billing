@extends('layouts.app')

@section('title', $pageTitle)

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Pelanggan', 'url' => route('customers.aktif')],
        ['label' => $pageTitle],
    ]" />
@endsection

@section('content')
    @php
        $isCompactStatusPage = in_array($activeTab, ['isolir', 'nonaktif'], true);
    @endphp

    <div
        x-data="customersPage(@js($customers), @js($routers), @js($initialSearch), @js($initialStatus))"
        class="space-y-5"
    >
        @if (! $isCompactStatusPage)
            {{-- Header & Tombol Aksi (Pelanggan Aktif / Semua) — Tertata 1 Baris Rapi --}}
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $pageTitle }}</h1>
                    <p class="mt-1 text-xs sm:text-sm text-slate-500">
                        Kelola data pelanggan dan status secret PPPoE pada router MikroTik.
                    </p>
                </div>

                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 shrink-0">
                    <x-ui.button variant="outline" size="sm" icon="upload" @click="$dispatch('open-modal', 'import-export')">
                        Import / Export
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" icon="user-plus" @click="openCreate()">
                        Tambah Pelanggan
                    </x-ui.button>
                    <x-ui.button variant="outline" size="sm" icon="arrow-left-right" @click="openMassRouter()">
                        Pindah Router Massal
                    </x-ui.button>
                    <x-ui.button variant="danger" size="sm" icon="ban" @click="openMassIsolir()">
                        Atur Isolir Massal
                    </x-ui.button>
                </div>
            </div>

            {{-- Banner Informasi Kode Pelanggan --}}
            <x-ui.alert variant="info" title="Informasi Kode Pelanggan" dismissible>
                Kode pelanggan dibuat otomatis oleh sistem saat pendaftaran dan bersifat <strong>permanen (tidak dapat diubah)</strong> untuk menjaga keabsahan riwayat tagihan. Data baru dari menu <strong>MikroTik &rarr; PPP Users</strong> yang disinkronkan akan langsung muncul di sini.
            </x-ui.alert>
        @else
            {{-- Header Sederhana & Bersih ala Sebilling untuk Pelanggan Isolir / Nonaktif --}}
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $pageTitle }}</h1>
            </div>
        @endif

        {{-- Tabel Pelanggan --}}
        <x-ui.data-table>
            <x-slot:toolbar>
                @if ($isCompactStatusPage)
                    {{-- Toolbar Ramping ala Sebilling (Search Panjang + Tombol Filter + Per Page) --}}
                    <div x-data="{ filterOpen: false }" class="relative flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <x-lucide-search class="w-4 h-4" />
                            </span>
                            <input
                                type="text"
                                x-model="search"
                                @input="page = 1"
                                placeholder="Cari nama, email, no. telepon, dan kode..."
                                class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            />
                            <button
                                type="button"
                                x-show="search.length > 0"
                                x-cloak
                                @click="search = ''; page = 1"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer"
                            >
                                <x-lucide-x class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <div class="relative" @click.outside="filterOpen = false">
                                <button
                                    type="button"
                                    @click="filterOpen = !filterOpen"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                >
                                    <x-lucide-filter class="w-3.5 h-3.5 text-slate-500" />
                                    <span>Filter</span>
                                </button>

                                <div
                                    x-show="filterOpen"
                                    x-cloak
                                    class="absolute right-0 z-30 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-4 shadow-dropdown space-y-3"
                                >
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Router MikroTik</label>
                                        <select x-model="routerFilter" @change="page = 1" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            <option value="">Semua Router</option>
                                            <template x-for="r in routers" :key="r.id">
                                                <option :value="r.name" x-text="r.name"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Mulai Tanggal Gabung</label>
                                        <input type="date" x-model="dateFilter" @change="page = 1" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs" />
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="button" @click="resetFilters(); filterOpen = false" class="text-xs font-medium text-brand-600 hover:underline cursor-pointer">
                                            Reset Filter
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <select x-model.number="perPage" @change="page = 1" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm font-medium text-slate-700">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                @else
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
                                    placeholder="Cari nama, kode, telepon, PPPoE..."
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-8 text-xs sm:text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                />
                                <button
                                    type="button"
                                    x-show="search.length > 0"
                                    x-cloak
                                    @click="search = ''; page = 1"
                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer"
                                >
                                    <x-lucide-x class="w-4 h-4" />
                                </button>
                            </div>

                            <select x-model="routerFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Router</option>
                                <template x-for="r in routers" :key="r.id">
                                    <option :value="r.name" x-text="r.name"></option>
                                </template>
                            </select>

                            @if ($activeTab === 'semua')
                                <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                    <option value="">Semua Status</option>
                                    <option value="Aktif">Aktif</option>
                                    <option value="Isolir">Isolir</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            @endif

                            <input
                                type="date"
                                x-model="dateFilter"
                                @change="page = 1"
                                title="Filter mulai tanggal bergabung"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm"
                            />

                            <x-ui.button
                                variant="outline"
                                size="sm"
                                icon="rotate-ccw"
                                x-show="search || routerFilter || dateFilter"
                                x-cloak
                                @click="resetFilters()"
                            >
                                Reset
                            </x-ui.button>
                        </div>

                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            <span x-show="selectedIds.length > 0" x-cloak class="font-semibold text-navy-900" x-text="selectedIds.length + ' dipilih •'"></span>
                            <select x-model.number="perPage" @change="page = 1" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                    </div>
                @endif
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    @if (! $isCompactStatusPage)
                        <th class="w-10 px-4 py-3.5">
                            <input type="checkbox" @change="toggleAll($event)" class="h-4 w-4 rounded border-slate-300 text-navy-900 cursor-pointer" />
                        </th>
                    @endif
                    <th class="px-4 py-3.5">NO.</th>
                    <th class="px-4 py-3.5">PELANGGAN</th>
                    <th class="px-4 py-3.5">KONTAK</th>
                    <th class="px-4 py-3.5">SECRET</th>
                    <th class="px-4 py-3.5">STATUS</th>
                    @if ($isCompactStatusPage)
                        <th class="px-4 py-3.5 text-right" x-show="filteredItems.length > 0">AKSI</th>
                    @else
                        <th class="px-4 py-3.5 text-right">AKSI</th>
                    @endif
                </tr>
            </x-slot:head>

            <template x-for="(item, idx) in paginatedItems" :key="item.id">
                <tr class="hover:bg-slate-50/80 transition-colors">
                    @if (! $isCompactStatusPage)
                        <td class="px-4 py-3.5">
                            <input type="checkbox" :value="item.id" x-model="selectedIds" class="h-4 w-4 rounded border-slate-300 text-navy-900 cursor-pointer" />
                        </td>
                    @endif
                    <td class="px-4 py-3.5 text-xs text-slate-500" x-text="((page - 1) * perPage) + idx + 1 + '.'"></td>
                    <td class="px-4 py-3.5">
                        <div class="flex items-center gap-2">
                            <a :href="'/customers/' + item.id" class="font-semibold text-slate-900 hover:text-brand-600" x-text="item.name"></a>
                            <span x-show="item.synced_from_mikrotik" class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">
                                Sync MikroTik
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500" x-text="'Kode: ' + item.id + ' • ' + item.joined_at"></p>
                        <span class="mt-1 inline-flex items-center rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-navy-900" x-text="item.router_name"></span>
                    </td>
                    <td class="px-4 py-3.5">
                        <p class="text-xs font-medium text-brand-600" x-text="item.phone"></p>
                        <div class="mt-0.5 flex items-center gap-1.5">
                            <span class="font-mono text-xs text-slate-600 truncate max-w-[190px]" x-text="item.pppoe_username || '-'"></span>
                            <button
                                type="button"
                                x-show="item.pppoe_username"
                                @click="copyText(item.pppoe_username)"
                                title="Salin username PPPoE"
                                class="text-slate-400 hover:text-navy-900 cursor-pointer"
                            >
                                <x-lucide-copy class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold"
                            :class="item.has_secret ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-red-50 text-red-700 ring-1 ring-red-600/20'"
                            x-text="item.has_secret ? 'ADA' : 'TIDAK ADA'"
                        ></span>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="statusBadgeClass(item.status)"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(item.status)"></span>
                            <span x-text="item.status.toUpperCase()"></span>
                        </span>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1">
                            <a
                                :href="'/customers/' + item.id"
                                title="Detail Pelanggan"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <x-lucide-eye class="w-3.5 h-3.5" />
                            </a>
                            <button
                                type="button"
                                @click="openEdit(item)"
                                title="Edit Pelanggan"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"
                            >
                                <x-lucide-pencil class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="toggleIsolir(item)"
                                :title="item.status === 'Isolir' ? 'Buka Isolir' : 'Isolir Pelanggan'"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 cursor-pointer"
                                :class="item.status === 'Isolir' ? 'text-emerald-600 hover:bg-emerald-50' : 'text-amber-600 hover:bg-amber-50'"
                            >
                                <x-lucide-power class="w-3.5 h-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="confirmDelete(item)"
                                title="Hapus Pelanggan"
                                class="rounded-lg border border-slate-200 bg-white p-1.5 text-red-600 hover:bg-red-50 cursor-pointer"
                            >
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </td>
                </tr>
            </template>

            <tr x-show="filteredItems.length === 0" x-cloak>
                <td colspan="{{ $isCompactStatusPage ? 5 : 7 }}" class="py-12 px-6">
                    @if ($isCompactStatusPage)
                        <div class="flex flex-col items-center justify-center text-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-1 ring-brand-500/20">
                                <x-lucide-user class="w-5 h-5" />
                            </div>
                            <h3 class="mt-3.5 text-sm font-semibold text-slate-900">Data Pelanggan Kosong</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Data pelanggan belum tersedia. Silahkan tambahkan pelanggan baru.
                            </p>
                        </div>
                    @else
                        <x-ui.empty-state
                            icon="users"
                            title="Data Pelanggan Kosong"
                            description="Data pelanggan pada kategori atau filter ini belum tersedia. Anda dapat menambahkan pelanggan baru atau menyinkronkan dari MikroTik."
                        >
                            <x-ui.button variant="outline" size="sm" icon="network" :href="route('network.mikrotik.users')">
                                Sync dari PPP Users
                            </x-ui.button>
                            <x-ui.button variant="primary" size="sm" icon="user-plus" @click="openCreate()">
                                Tambah Pelanggan
                            </x-ui.button>
                        </x-ui.empty-state>
                    @endif
                </td>
            </tr>

            <x-slot:footer>
                <x-ui.client-pagination />
            </x-slot:footer>
        </x-ui.data-table>

        {{-- Modal Tambah / Edit Pelanggan --}}
        <x-ui.modal name="customer-form" title="Formulir Data Pelanggan" maxWidth="lg">
            <form id="customer-modal-form" @submit.prevent="saveCustomer()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pelanggan <span class="text-red-500">*</span></label>
                        <input type="text" x-model="form.name" placeholder="Nama lengkap atau badan usaha" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon / WA <span class="text-red-500">*</span></label>
                        <input type="text" x-model="form.phone" placeholder="0812-xxxx-xxxx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.phone" x-text="errors.phone" class="mt-1 text-xs text-red-600"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email (Opsional)</label>
                        <input type="email" x-model="form.email" placeholder="pelanggan@email.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.email" x-text="errors.email" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Router MikroTik</label>
                        <select x-model="form.router_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <template x-for="r in routers" :key="r.id">
                                <option :value="r.name" x-text="r.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username PPPoE</label>
                        <input type="text" x-model="form.pppoe_username" placeholder="nama@jetsnet" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tipe</label>
                        <select x-model="form.type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Individu">Individu</option>
                            <option value="Bisnis">Bisnis</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Bergabung</label>
                        <input type="date" x-model="form.joined_at" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                        <select x-model="form.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Aktif">Aktif</option>
                            <option value="Isolir">Isolir</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap <span class="text-red-500">*</span></label>
                    <textarea rows="2" x-model="form.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <p x-show="errors.address" x-text="errors.address" class="mt-1 text-xs text-red-600"></p>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'customer-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="customer-modal-form" variant="primary" icon="check">Simpan Pelanggan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Import / Export --}}
        <x-ui.modal name="import-export" title="Import & Export Data Pelanggan (Sebilling)" maxWidth="md">
            <div class="space-y-4 text-xs">
                <div class="rounded-xl border border-slate-200 p-4 space-y-2.5">
                    <p class="text-sm font-semibold text-slate-900">Import Pelanggan dari CSV (Sebilling)</p>
                    <p class="text-slate-500">Header yang didukung: <code class="font-mono">kode_pelanggan, nama, telepon, email, nik, tipe, alamat, alamat_pasang, koordinat, fat_code, tgl_bergabung, status</code>.</p>
                    <input type="file" x-ref="csvImportFile" accept=".csv,.txt" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-1.5 file:font-semibold file:text-navy-900" />
                    <x-ui.button size="sm" variant="primary" icon="upload" @click="importCsv()">
                        Proses Import ke MySQL
                    </x-ui.button>
                </div>
                <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Export Data Pelanggan (Sebilling)</p>
                        <p class="text-slate-500">Unduh seluruh data pelanggan dalam format CSV.</p>
                    </div>
                    <x-ui.button size="sm" variant="outline" icon="file-spreadsheet" :href="route('customers.export')">
                        Export CSV
                    </x-ui.button>
                </div>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'import-export')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Pindah Router Massal --}}
        <x-ui.modal name="mass-router" title="Pindah Router / Lokasi Massal" maxWidth="sm">
            <div class="space-y-3">
                <p class="text-xs text-slate-600">Memindahkan <strong x-text="selectedIds.length"></strong> pelanggan terpilih ke router tujuan:</p>
                <select x-model="targetRouter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <template x-for="r in routers" :key="r.id">
                        <option :value="r.name" x-text="r.name + ' (' + r.location + ')'"></option>
                    </template>
                </select>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'mass-router')">Batal</x-ui.button>
                <x-ui.button variant="primary" icon="check" @click="applyMassRouter()">Terapkan Pindah Router</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Atur Isolir Massal --}}
        <x-ui.modal name="mass-isolir" title="Atur Status Isolir Massal" maxWidth="sm">
            <div class="space-y-3">
                <p class="text-xs text-slate-600">Ubah status untuk <strong x-text="selectedIds.length"></strong> pelanggan terpilih:</p>
                <select x-model="targetIsolirStatus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="Isolir">Isolir Layanan (Profile ISOLIR)</option>
                    <option value="Aktif">Aktifkan Kembali (Buka Isolir)</option>
                    <option value="Nonaktif">Nonaktifkan Permanen</option>
                </select>
            </div>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'mass-isolir')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="ban" @click="applyMassIsolir()">Terapkan Status</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Konfirmasi Hapus --}}
        <x-ui.modal name="customer-delete" title="Hapus Data Pelanggan" maxWidth="sm">
            <p class="text-sm text-slate-600">
                Yakin ingin menghapus pelanggan <strong class="text-slate-900" x-text="deletingItem?.name"></strong>?
            </p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'customer-delete')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" @click="deleteCustomer()">Ya, Hapus</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('customersPage', (initialItems, routers, initialSearch, initialStatus) => ({
                    items: initialItems,
                    routers,
                    search: initialSearch || '',
                    routerFilter: '',
                    statusFilter: initialStatus || '',
                    dateFilter: '',
                    page: 1,
                    perPage: 10,
                    selectedIds: [],
                    targetRouter: routers[0]?.name || '',
                    targetIsolirStatus: 'Isolir',
                    editingId: null,
                    deletingItem: null,
                    syncedCount: 0,
                    errors: {},
                    form: { name: '', phone: '', email: '', type: 'Individu', router_name: routers[0]?.name || '', pppoe_username: '', address: '', joined_at: '{{ now()->format('Y-m-d') }}', status: 'Aktif' },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(item => {
                            const matchQ = !q ||
                                item.id.toLowerCase().includes(q) ||
                                item.name.toLowerCase().includes(q) ||
                                item.phone.toLowerCase().includes(q) ||
                                (item.pppoe_username || '').toLowerCase().includes(q) ||
                                item.address.toLowerCase().includes(q);
                            const matchR = !this.routerFilter || item.router_name === this.routerFilter;
                            const matchStatus = !this.statusFilter || item.status === this.statusFilter;
                            const matchDate = !this.dateFilter || item.joined_at >= this.dateFilter;
                            return matchQ && matchR && matchStatus && matchDate;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    resetFilters() {
                        this.search = '';
                        this.routerFilter = '';
                        this.dateFilter = '';
                        this.page = 1;
                    },

                    toggleAll(e) {
                        if (e.target.checked) {
                            this.selectedIds = this.paginatedItems.map(i => i.id);
                        } else {
                            this.selectedIds = [];
                        }
                    },

                    copyText(text) {
                        navigator.clipboard?.writeText(text);
                        window.notify('info', 'Disalin', `${text} disalin ke clipboard.`);
                    },

                    openMassRouter() {
                        if (this.selectedIds.length === 0) {
                            window.notify('warning', 'Pilih Pelanggan', 'Centang minimal 1 pelanggan pada tabel terlebih dahulu.');
                            return;
                        }
                        this.$dispatch('open-modal', 'mass-router');
                    },

                    async applyMassRouter() {
                        try {
                            const res = await window.apiRequest(@js(route('customers.mass-router')), 'POST', {
                                customer_ids: this.selectedIds,
                                router_name: this.targetRouter,
                            });
                            this.items.forEach(i => {
                                if (this.selectedIds.includes(i.id)) i.router_name = this.targetRouter;
                            });
                            window.notify('success', 'Router Dipindahkan', res.message);
                            this.selectedIds = [];
                            this.$dispatch('close-modal', 'mass-router');
                        } catch (err) {
                            window.notify('error', 'Gagal Pindah Router', err.message);
                        }
                    },

                    openMassIsolir() {
                        if (this.selectedIds.length === 0) {
                            window.notify('warning', 'Pilih Pelanggan', 'Centang minimal 1 pelanggan pada tabel terlebih dahulu.');
                            return;
                        }
                        this.$dispatch('open-modal', 'mass-isolir');
                    },

                    async applyMassIsolir() {
                        try {
                            const res = await window.apiRequest(@js(route('customers.mass-status')), 'POST', {
                                customer_ids: this.selectedIds,
                                status: this.targetIsolirStatus,
                            });
                            this.items.forEach(i => {
                                if (this.selectedIds.includes(i.id)) i.status = this.targetIsolirStatus;
                            });
                            window.notify('warning', 'Status Diperbarui', res.message);
                            this.selectedIds = [];
                            this.$dispatch('close-modal', 'mass-isolir');
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Status', err.message);
                        }
                    },

                    async toggleIsolir(item) {
                        try {
                            const res = await window.apiRequest(`/customers/${item.id}/toggle-isolir`, 'PATCH');
                            item.status = res.status;
                            window.notify(res.status === 'Isolir' ? 'warning' : 'success', 'Status Diperbarui', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Isolir', err.message);
                        }
                    },

                    openCreate() {
                        this.editingId = null;
                        this.errors = {};
                        this.form = { name: '', phone: '', email: '', type: 'Individu', router_name: this.routers[0]?.name || '', pppoe_username: '', address: '', joined_at: '{{ now()->format('Y-m-d') }}', status: this.statusFilter || 'Aktif' };
                        this.$dispatch('open-modal', 'customer-form');
                    },

                    openEdit(item) {
                        this.editingId = item.id;
                        this.errors = {};
                        this.form = { ...item, email: item.email === '-' ? '' : item.email, pppoe_username: item.pppoe_username === '-' ? '' : item.pppoe_username };
                        this.$dispatch('open-modal', 'customer-form');
                    },

                    async saveCustomer() {
                        this.errors = {};
                        if (!this.form.name.trim()) this.errors.name = 'Nama pelanggan wajib diisi.';
                        if (!this.form.phone.trim()) this.errors.phone = 'Nomor telepon wajib diisi.';
                        if (this.form.email && !this.form.email.includes('@')) this.errors.email = 'Format email tidak valid.';
                        if (!this.form.address.trim()) this.errors.address = 'Alamat wajib diisi.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/customers/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(i => i.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Pelanggan Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('customers.store')), 'POST', this.form);
                                this.items.unshift(res.item);
                                window.notify('success', 'Pelanggan Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'customer-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Pelanggan', err.message);
                        }
                    },

                    async importCsv() {
                        const file = this.$refs.csvImportFile?.files?.[0];
                        if (!file) {
                            window.notify('warning', 'Pilih File CSV', 'Silakan pilih file CSV terlebih dahulu.');
                            return;
                        }
                        const fd = new FormData();
                        fd.append('file', file);
                        try {
                            const res = await window.apiRequest(@js(route('customers.import')), 'POST', fd);
                            window.notify('success', 'Import Berhasil', res.message);
                            setTimeout(() => window.location.reload(), 600);
                        } catch (err) {
                            window.notify('error', 'Gagal Import CSV', err.message);
                        }
                    },

                    confirmDelete(item) { this.deletingItem = item; this.$dispatch('open-modal', 'customer-delete'); },

                    async deleteCustomer() {
                        if (!this.deletingItem) return;
                        try {
                            const res = await window.apiRequest(`/customers/${this.deletingItem.id}`, 'DELETE');
                            this.items = this.items.filter(i => i.id !== this.deletingItem.id);
                            this.$dispatch('close-modal', 'customer-delete');
                            window.notify('warning', 'Pelanggan Dihapus', res.message);
                        } catch (err) {
                            this.$dispatch('close-modal', 'customer-delete');
                            window.notify('error', 'Tidak Dapat Menghapus', err.message);
                        }
                    },

                    statusBadgeClass(status) {
                        return {
                            'Aktif': 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                            'Isolir': 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20',
                            'Nonaktif': 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-600/15',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },

                    statusDotClass(status) {
                        return {
                            'Aktif': 'bg-emerald-500',
                            'Isolir': 'bg-red-500',
                            'Nonaktif': 'bg-slate-500',
                        }[status] || 'bg-slate-500';
                    },
                }));
            });
        </script>
    @endpush
@endsection
