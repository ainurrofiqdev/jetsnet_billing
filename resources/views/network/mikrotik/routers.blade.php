@extends('layouts.app')

@section('title', 'MikroTik — Router')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Mikrotik', 'url' => route('network.mikrotik.routers')],
        ['label' => 'Router'],
    ]" />
@endsection

@section('content')
    <div x-data="mikrotikRoutersPage(@js($routers))" class="space-y-5">
        {{-- Header Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Router</h1>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500">
                    Kelola koneksi API router MikroTik per POP yang tersimpan terenkripsi di MySQL.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('network.mikrotik.monitor') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                >
                    <x-lucide-activity class="w-4 h-4 text-brand-600" />
                    Monitor Router
                </a>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer"
                >
                    <x-lucide-plus-square class="w-4 h-4" />
                    Tambah Router
                </button>
            </div>
        </div>

        {{-- Search & Per Page Toolbar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:w-80">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <x-lucide-search class="w-4 h-4" />
                </span>
                <input
                    type="text"
                    x-model="search"
                    @input="currentPage = 1"
                    placeholder="Cari nama, username, ip perangkat..."
                    class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-4 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                />
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-3">
                <select
                    x-model.number="perPage"
                    @change="currentPage = 1"
                    aria-label="Jumlah data per halaman"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 focus:border-brand-500 focus:outline-none"
                >
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>

        {{-- Daftar Kartu Router (Gaya Sebilling) --}}
        <div class="space-y-4">
            <template x-if="paginatedRouters.length === 0">
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-card">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <x-lucide-server class="w-6 h-6" />
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Belum Ada Router MikroTik</h3>
                    <p class="mt-1 text-xs text-slate-500 max-w-md mx-auto">
                        Tambahkan router MikroTik POP Anda atau sesuaikan kata kunci pencarian untuk menampilkan perangkat.
                    </p>
                    <button
                        type="button"
                        @click="openCreate()"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-600 hover:bg-brand-700 px-4 py-2 text-xs font-semibold text-white cursor-pointer"
                    >
                        <x-lucide-plus class="w-4 h-4" />
                        Tambah Router Pertama
                    </button>
                </div>
            </template>

            <template x-for="r in paginatedRouters" :key="r.id">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-card overflow-hidden transition-colors">
                    <div class="p-5 sm:p-6 space-y-5">
                        {{-- Baris Identitas Router --}}
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-900 dark:bg-zinc-800 text-white shadow-xs">
                                    <x-lucide-network class="w-5 h-5" />
                                    <span
                                        class="absolute -top-1.5 -right-1.5 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-zinc-900"
                                        x-text="r.ppp_users_count"
                                        title="Total PPP Secret terhubung"
                                    ></span>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-bold text-slate-900" x-text="r.name"></h2>
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                            :class="r.status === 'Terhubung'
                                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-500/20'
                                                : 'bg-red-50 text-red-700 ring-1 ring-red-500/20'"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="r.status === 'Terhubung' ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                            <span x-text="r.status"></span>
                                        </span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700" x-text="r.model || 'MikroTik RouterOS'"></span>
                                        <span class="text-xs text-slate-400" x-text="'ROS: ' + (r.ros_version || '-')"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <a
                                    :href="'{{ route('network.mikrotik.monitor') }}?router=' + encodeURIComponent(r.id)"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"
                                >
                                    <x-lucide-activity class="w-3.5 h-3.5 text-brand-600" />
                                    Monitor
                                </a>
                                <button
                                    type="button"
                                    @click="testApi(r)"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
                                >
                                    <x-lucide-plug class="w-3.5 h-3.5 text-slate-500" />
                                    Tes API
                                </button>
                            </div>
                        </div>

                        {{-- 3 Kotak Info: Username, IP Address, Lokasi & Secret --}}
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white border border-slate-200 text-amber-500">
                                    <x-lucide-user class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Username</p>
                                    <p class="mt-0.5 truncate font-mono text-sm font-semibold text-slate-900" x-text="r.username"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white border border-slate-200 text-brand-600">
                                    <x-lucide-globe class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">IP Address</p>
                                    <p class="mt-0.5 truncate font-mono text-sm font-semibold text-slate-900" x-text="r.host + ':' + r.api_port"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white border border-slate-200 text-violet-500">
                                    <x-lucide-server class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Lokasi POP</p>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-slate-900" x-text="(r.location || '-') + ' (' + r.ppp_users_count + ' PPP)'"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Edit & Hapus --}}
                        <div class="flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                @click="openEdit(r)"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors cursor-pointer"
                            >
                                <x-lucide-pencil class="w-3.5 h-3.5" />
                                Edit
                            </button>
                            <button
                                type="button"
                                @click="openDelete(r)"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-rose-500 hover:bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors cursor-pointer"
                            >
                                <x-lucide-trash-2 class="w-3.5 h-3.5" />
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- Footer Timestamp --}}
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between border-t border-slate-200 bg-slate-50/50 px-5 sm:px-6 py-2.5 text-[11px] text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <x-lucide-clock class="w-3.5 h-3.5 text-slate-400" />
                            <span>Dibuat: <span class="font-medium text-slate-700" x-text="r.created_at_formatted || '-'"></span></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-lucide-clock class="w-3.5 h-3.5 text-slate-400" />
                            <span>Diperbarui: <span class="font-medium text-slate-700" x-text="r.updated_at_formatted || '-'"></span></span>
                        </span>
                    </div>
                </div>
            </template>
        </div>

        {{-- Pagination Footer --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pt-1">
            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-900" x-text="filteredRouters.length === 0 ? 0 : ((currentPage - 1) * perPage + 1)"></span>
                sampai
                <span class="font-semibold text-slate-900" x-text="Math.min(currentPage * perPage, filteredRouters.length)"></span>
                dari
                <span class="font-semibold text-slate-900" x-text="filteredRouters.length"></span>
                entri
            </p>

            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="if (currentPage > 1) currentPage--"
                    :disabled="currentPage <= 1"
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                    aria-label="Sebelumnya"
                >
                    <x-lucide-chevron-left class="w-4 h-4" />
                </button>
                <template x-for="page in totalPages" :key="page">
                    <button
                        type="button"
                        @click="currentPage = page"
                        x-text="page"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold transition-colors cursor-pointer"
                        :class="currentPage === page
                            ? 'bg-brand-600 text-white shadow-xs'
                            : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                    ></button>
                </template>
                <button
                    type="button"
                    @click="if (currentPage < totalPages) currentPage++"
                    :disabled="currentPage >= totalPages"
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                    aria-label="Berikutnya"
                >
                    <x-lucide-chevron-right class="w-4 h-4" />
                </button>
            </div>
        </div>

        {{-- Modal Tambah / Edit Router (Gaya Sebilling) --}}
        <div
            x-show="formModalOpen"
            x-cloak
            @keydown.escape.window="formModalOpen = false"
            class="fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
        >
            <div @click="formModalOpen = false" class="fixed inset-0 bg-black/65 backdrop-blur-[2px]"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div @click.stop class="relative w-full max-w-xl rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
                    {{-- Header Modal --}}
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-brand-600">
                                <x-lucide-plus-square x-show="!editingId" class="w-5 h-5" />
                                <x-lucide-pencil x-show="editingId" x-cloak class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900" x-text="editingId ? 'Edit Router' : 'Tambah Router'"></h3>
                                <p class="text-xs text-slate-500">Konfigurasi perangkat MikroTik dan autentikasi API RouterOS.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="formModalOpen = false"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer"
                            aria-label="Tutup modal"
                        >
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>

                    {{-- Body Modal --}}
                    <form id="router-modal-form" @submit.prevent="saveRouter()" class="p-6 space-y-5">
                        {{-- Section 1: Informasi Router --}}
                        <div class="space-y-4">
                            <div class="flex items-center gap-2">
                                <span class="h-4 w-1 rounded-full bg-brand-600"></span>
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-900">Informasi Router</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Nama Router <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        x-model="form.name"
                                        required
                                        placeholder="Ketik Nama Router"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        IP Router / Hostname <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        x-model="form.host"
                                        @input="syncPortFromHost()"
                                        required
                                        placeholder="Contoh: 192.168.1.1 atau 103.18.185.2:8765"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Username <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        x-model="form.username"
                                        required
                                        placeholder="Ketik Username Router"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Password <span x-show="!editingId" class="text-rose-500">*</span>
                                        <span x-show="editingId" x-cloak class="font-normal text-slate-400">(opsional saat edit)</span>
                                    </label>
                                    <div class="relative">
                                        <input
                                            :type="showPwd ? 'text' : 'password'"
                                            x-model="form.password"
                                            :required="!editingId"
                                            :placeholder="editingId ? 'Kosongkan jika password tetap' : 'Ketik Password Router'"
                                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 pr-10 text-sm font-mono text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                        />
                                        <button
                                            type="button"
                                            @click="showPwd = !showPwd"
                                            aria-label="Tampilkan atau sembunyikan password"
                                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 cursor-pointer"
                                        >
                                            <x-lucide-eye x-show="!showPwd" class="w-4 h-4" />
                                            <x-lucide-eye-off x-show="showPwd" x-cloak class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Section 2: Detail Tambahan (Opsional) --}}
                        <div class="space-y-4 pt-1 border-t border-slate-200">
                            <div class="flex items-center gap-2 pt-3">
                                <span class="h-4 w-1 rounded-full bg-brand-600"></span>
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-900">Detail Perangkat (Opsional)</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Port API</label>
                                    <input
                                        type="number"
                                        x-model.number="form.api_port"
                                        min="1"
                                        max="65535"
                                        placeholder="8728"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Model Perangkat</label>
                                    <input
                                        type="text"
                                        x-model="form.model"
                                        placeholder="MikroTik RB4011iGS+"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Lokasi POP</label>
                                    <input
                                        type="text"
                                        x-model="form.location"
                                        placeholder="POP Jember Kota"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-brand-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </form>

                    {{-- Footer Modal --}}
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50/70 px-6 py-3.5">
                        <button
                            type="button"
                            @click="formModalOpen = false"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                        >
                            <x-lucide-ban class="w-3.5 h-3.5" />
                            Batal
                        </button>
                        <button
                            type="submit"
                            form="router-modal-form"
                            :disabled="submitting"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-60 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors cursor-pointer"
                        >
                            <x-lucide-save class="w-3.5 h-3.5" />
                            <span x-text="submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Konfirmasi Hapus Router --}}
        <div
            x-show="deleteModalOpen"
            x-cloak
            @keydown.escape.window="deleteModalOpen = false"
            class="fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
        >
            <div @click="deleteModalOpen = false" class="fixed inset-0 bg-black/65 backdrop-blur-[2px]"></div>

            <div class="flex min-h-full items-center justify-center p-4">
                <div @click.stop class="relative w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
                    <div class="p-6 space-y-4">
                        <div class="flex items-start gap-3.5">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                <x-lucide-alert-triangle class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Hapus Router MikroTik?</h3>
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                    Anda akan menghapus router
                                    <span class="font-semibold text-slate-900" x-text="deletingRouter?.name"></span>
                                    (<span class="font-mono" x-text="deletingRouter ? (deletingRouter.host + ':' + deletingRouter.api_port) : ''"></span>).
                                    Tindakan ini dicatat dalam log audit sistem.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50/70 px-6 py-3.5">
                        <button
                            type="button"
                            @click="deleteModalOpen = false"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="confirmDelete()"
                            :disabled="submitting"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 px-4 py-2 text-xs font-semibold text-white cursor-pointer"
                        >
                            <x-lucide-trash-2 class="w-3.5 h-3.5" />
                            <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus Router'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('mikrotikRoutersPage', (routers) => ({
                    routers,
                    search: '',
                    perPage: 10,
                    currentPage: 1,
                    formModalOpen: false,
                    deleteModalOpen: false,
                    editingId: null,
                    deletingRouter: null,
                    submitting: false,
                    showPwd: false,
                    form: {
                        name: '',
                        model: '',
                        host: '',
                        api_port: 8728,
                        username: '',
                        password: '',
                        location: '',
                    },

                    get filteredRouters() {
                        const q = this.search.trim().toLowerCase();
                        return this.routers.filter(r => {
                            if (!q) return true;
                            return (r.name || '').toLowerCase().includes(q)
                                || (r.username || '').toLowerCase().includes(q)
                                || (r.host || '').toLowerCase().includes(q)
                                || (r.location || '').toLowerCase().includes(q);
                        });
                    },

                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filteredRouters.length / this.perPage));
                    },

                    get paginatedRouters() {
                        if (this.currentPage > this.totalPages) this.currentPage = this.totalPages;
                        const start = (this.currentPage - 1) * this.perPage;
                        return this.filteredRouters.slice(start, start + this.perPage);
                    },

                    syncPortFromHost() {
                        const match = String(this.form.host || '').trim().match(/^[^:\s]+:(\d{1,5})$/);
                        if (match) {
                            const p = Number(match[1]);
                            if (p >= 1 && p <= 65535) {
                                this.form.api_port = p;
                            }
                        }
                    },

                    openCreate() {
                        this.editingId = null;
                        this.showPwd = false;
                        this.form = {
                            name: '',
                            model: '',
                            host: '',
                            api_port: 8728,
                            username: '',
                            password: '',
                            location: '',
                        };
                        this.formModalOpen = true;
                    },

                    openEdit(r) {
                        this.editingId = r.id;
                        this.showPwd = false;
                        this.form = {
                            name: r.name || '',
                            model: r.model || '',
                            host: r.host || '',
                            api_port: r.api_port || 8728,
                            username: r.username || '',
                            password: '',
                            location: r.location === '-' ? '' : (r.location || ''),
                        };
                        this.formModalOpen = true;
                    },

                    openDelete(r) {
                        this.deletingRouter = r;
                        this.deleteModalOpen = true;
                    },

                    async saveRouter() {
                        if (this.submitting) return;
                        this.submitting = true;
                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/network/mikrotik/routers/${this.editingId}`, 'PUT', this.form);
                                const idx = this.routers.findIndex(r => r.id === this.editingId);
                                if (idx !== -1) this.routers[idx] = res.item;
                                window.notify('success', 'Router Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('network.mikrotik.routers.store')), 'POST', this.form);
                                this.routers.unshift(res.item);
                                window.notify('success', 'Router Ditambahkan', res.message);
                            }
                            this.formModalOpen = false;
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Router', err.message);
                        } finally {
                            this.submitting = false;
                        }
                    },

                    async confirmDelete() {
                        if (!this.deletingRouter || this.submitting) return;
                        this.submitting = true;
                        try {
                            const res = await window.apiRequest(`/network/mikrotik/routers/${this.deletingRouter.id}`, 'DELETE');
                            this.routers = this.routers.filter(r => r.id !== this.deletingRouter.id);
                            this.deleteModalOpen = false;
                            window.notify('success', 'Router Dihapus', res.message);
                        } catch (err) {
                            window.notify('error', 'Tidak Dapat Menghapus Router', err.message);
                        } finally {
                            this.submitting = false;
                        }
                    },

                    testApi(r) {
                        if (r.status === 'Terputus') {
                            window.notify('error', 'Koneksi API Terputus', `${r.name} (${r.host}:${r.api_port}) berstatus Terputus.`);
                        } else {
                            window.notify('success', 'Konfigurasi Router Tersimpan', `${r.name} (${r.host}:${r.api_port}) siap dihubungkan ke modul RouterOS API.`);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
