@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Role')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Pengguna & Role'],
    ]" />
@endsection

@section('content')
    <div x-data="usersPage(@js($users), @js($rolesMatrix))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Pengguna &amp; Role</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola akun pengguna (Admin, Customer Service, NOC, Teknisi, Collector, Pelanggan) dan matriks hak akses MySQL.
                </p>
            </div>

            <x-ui.button variant="primary" icon="user-plus" @click="openCreate()">
                Tambah Pengguna
            </x-ui.button>
        </div>

        <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card">
            <x-ui.tabs
                :tabs="[
                    ['id' => 'users', 'label' => 'Daftar Pengguna', 'icon' => 'users', 'badge' => count($users)],
                    ['id' => 'roles', 'label' => 'Role & Permission (UI)', 'icon' => 'shield-check', 'badge' => 6],
                ]"
                default="users"
            >
                {{-- Tab 1: Daftar Pengguna --}}
                <x-ui.tab-panel id="users">
                    <div class="space-y-4 pt-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="relative w-full sm:w-64">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-lucide-search class="w-4 h-4" />
                                </span>
                                <input type="text" x-model="search" @input="page = 1" placeholder="Cari nama, username, email..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                            </div>

                            <select x-model="roleFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Role</option>
                                <option value="Admin">Admin</option>
                                <option value="Customer Service">Customer Service</option>
                                <option value="NOC">NOC</option>
                                <option value="Teknisi">Teknisi</option>
                                <option value="Collector">Collector</option>
                                <option value="Pelanggan">Pelanggan</option>
                            </select>

                            <select x-model="statusFilter" @change="page = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Status</option>
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Nama Pengguna</th>
                                        <th class="px-4 py-3">Username</th>
                                        <th class="px-4 py-3">Email &amp; Telepon</th>
                                        <th class="px-4 py-3">Role</th>
                                        <th class="px-4 py-3">Status Akun</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="u in paginatedItems" :key="u.id">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-slate-900" x-text="u.name"></p>
                                                <p class="text-[11px] text-slate-500" x-text="u.id + ' • Login: ' + u.last_login"></p>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-xs text-slate-700" x-text="u.username"></td>
                                            <td class="px-4 py-3 text-xs">
                                                <p class="text-slate-800" x-text="u.email"></p>
                                                <p class="text-slate-500" x-text="u.phone"></p>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <x-ui.badge variant="navy" size="sm"><span x-text="u.role"></span></x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span
                                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                                    :class="u.status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600'"
                                                    x-text="u.status"
                                                ></span>
                                            </td>
                                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" @click="openDetail(u)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-eye class="w-3.5 h-3.5" /></button>
                                                    <button type="button" @click="openEdit(u)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-pencil class="w-3.5 h-3.5" /></button>
                                                    <button type="button" @click="confirmDelete(u)" class="rounded-lg border border-slate-200 p-1.5 text-red-600 hover:bg-red-50 cursor-pointer"><x-lucide-trash-2 class="w-3.5 h-3.5" /></button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <x-ui.client-pagination />
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 2: Manajemen Role & Permission --}}
                <x-ui.tab-panel id="roles">
                    <div class="space-y-5 pt-2">
                        <x-ui.alert variant="info">
                            Pengaturan Role &amp; Permission terhubung langsung ke MySQL. Perubahan checklist hak akses akan berlaku pada sesi pengguna role terkait.
                        </x-ui.alert>

                        <div class="flex flex-wrap gap-2">
                            <template x-for="(perms, roleName) in rolesMatrix" :key="roleName">
                                <button
                                    type="button"
                                    @click="selectedRole = roleName"
                                    :class="selectedRole === roleName ? 'bg-navy-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer"
                                    x-text="roleName"
                                ></button>
                            </template>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Modul Sistem</th>
                                        <th class="px-4 py-3 text-center">Lihat</th>
                                        <th class="px-4 py-3 text-center">Tambah</th>
                                        <th class="px-4 py-3 text-center">Ubah / Kelola</th>
                                        <th class="px-4 py-3 text-center">Hapus / Tutup</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="mod in ['pelanggan', 'billing', 'jaringan', 'tiket', 'pengguna']" :key="mod">
                                        <tr>
                                            <td class="px-4 py-3 font-semibold capitalize text-slate-800" x-text="mod"></td>
                                            <template x-for="act in ['view', 'create', 'edit', 'delete']" :key="act">
                                                <td class="px-4 py-3 text-center">
                                                    <input
                                                        type="checkbox"
                                                        :checked="hasPerm(mod, act)"
                                                        @change="togglePerm(mod, act)"
                                                        class="h-4 w-4 rounded border-slate-300 text-navy-900 focus:ring-navy-900 cursor-pointer"
                                                    />
                                                </td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex justify-end">
                            <x-ui.button variant="primary" size="sm" icon="save" @click="saveRoleMatrix()">
                                Simpan Matriks Role
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.tab-panel>
            </x-ui.tabs>
        </div>

        {{-- Modal Tambah / Edit Pengguna --}}
        <x-ui.modal name="user-form" title="Formulir Akun Pengguna" maxWidth="lg">
            <form id="user-modal-form" @submit.prevent="saveUser()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" x-model="form.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username <span class="text-red-500">*</span></label>
                        <input type="text" x-model="form.username" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                        <p x-show="errors.username" x-text="errors.username" class="mt-1 text-xs text-red-600"></p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                        <input type="email" x-model="form.email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <p x-show="errors.email" x-text="errors.email" class="mt-1 text-xs text-red-600"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                        <input type="text" x-model="form.phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                        <select x-model="form.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Admin">Admin</option>
                            <option value="Customer Service">Customer Service</option>
                            <option value="NOC">NOC</option>
                            <option value="Teknisi">Teknisi</option>
                            <option value="Collector">Collector</option>
                            <option value="Pelanggan">Pelanggan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status Akun</label>
                        <select x-model="form.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        Kata Sandi <span class="text-xs font-normal text-slate-500" x-text="editingId ? '(kosongkan jika tidak ingin mengubah)' : '(default: password jika dikosongkan)'"></span>
                    </label>
                    <input type="password" x-model="form.password" placeholder="Minimal 6 karakter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'user-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="user-modal-form" variant="primary" icon="check">Simpan Pengguna</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail Pengguna --}}
        <x-ui.modal name="user-detail" title="Detail Pengguna" maxWidth="sm">
            <template x-if="activeUser">
                <div class="space-y-3 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1">
                        <p class="font-mono text-slate-500" x-text="activeUser.id + ' • @' + activeUser.username"></p>
                        <h3 class="text-base font-bold text-slate-900" x-text="activeUser.name"></h3>
                        <p class="font-semibold text-navy-900" x-text="activeUser.role"></p>
                    </div>
                    <p><strong>Email:</strong> <span x-text="activeUser.email"></span></p>
                    <p><strong>Telepon:</strong> <span x-text="activeUser.phone"></span></p>
                    <p><strong>Login Terakhir:</strong> <span x-text="activeUser.last_login"></span></p>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'user-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Konfirmasi Hapus --}}
        <x-ui.modal name="user-delete" title="Hapus Pengguna" maxWidth="sm">
            <p class="text-sm text-slate-600">Yakin ingin menghapus akun <strong class="text-slate-900" x-text="deletingUser?.name"></strong>?</p>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'user-delete')">Batal</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" @click="deleteUser()">Ya, Hapus</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('usersPage', (initialItems, rolesMatrix) => ({
                    items: initialItems,
                    rolesMatrix,
                    selectedRole: 'Customer Service',
                    search: '',
                    roleFilter: '',
                    statusFilter: '',
                    page: 1,
                    perPage: 6,
                    editingId: null,
                    activeUser: null,
                    deletingUser: null,
                    errors: {},
                    form: { name: '', username: '', email: '', phone: '', role: 'Customer Service', status: 'Aktif', password: '' },

                    get filteredItems() {
                        const q = this.search.trim().toLowerCase();
                        return this.items.filter(u => {
                            const matchQ = !q || u.name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q) || u.email.toLowerCase().includes(q);
                            const matchRole = !this.roleFilter || u.role === this.roleFilter;
                            const matchStatus = !this.statusFilter || u.status === this.statusFilter;
                            return matchQ && matchRole && matchStatus;
                        });
                    },

                    get totalPages() { return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage)); },
                    get paginatedItems() { const s = (this.page - 1) * this.perPage; return this.filteredItems.slice(s, s + this.perPage); },

                    hasPerm(mod, act) {
                        const list = this.rolesMatrix[this.selectedRole]?.[mod] || [];
                        if (act === 'edit') return list.includes('edit') || list.includes('manage') || list.includes('verify') || list.includes('assign');
                        if (act === 'delete') return list.includes('delete') || list.includes('close');
                        return list.includes(act);
                    },

                    togglePerm(mod, act) {
                        const roleObj = this.rolesMatrix[this.selectedRole];
                        if (!roleObj[mod]) roleObj[mod] = [];
                        if (roleObj[mod].includes(act)) {
                            roleObj[mod] = roleObj[mod].filter(a => a !== act);
                        } else {
                            roleObj[mod].push(act);
                        }
                    },

                    async saveRoleMatrix() {
                        try {
                            const res = await window.apiRequest(@js(route('users.roles-matrix')), 'POST', {
                                role: this.selectedRole,
                                matrix: this.rolesMatrix[this.selectedRole],
                            });
                            window.notify('success', 'Permission Tersimpan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Role', err.message);
                        }
                    },

                    openCreate() {
                        this.editingId = null;
                        this.errors = {};
                        this.form = { name: '', username: '', email: '', phone: '', role: 'Customer Service', status: 'Aktif', password: '' };
                        this.$dispatch('open-modal', 'user-form');
                    },

                    openEdit(u) {
                        this.editingId = u.id;
                        this.errors = {};
                        this.form = { ...u, password: '' };
                        this.$dispatch('open-modal', 'user-form');
                    },

                    openDetail(u) { this.activeUser = u; this.$dispatch('open-modal', 'user-detail'); },
                    confirmDelete(u) { this.deletingUser = u; this.$dispatch('open-modal', 'user-delete'); },

                    async saveUser() {
                        this.errors = {};
                        if (!this.form.name.trim()) this.errors.name = 'Nama wajib diisi.';
                        if (!this.form.username.trim()) this.errors.username = 'Username wajib diisi.';
                        if (!this.form.email.includes('@')) this.errors.email = 'Email tidak valid.';
                        if (Object.keys(this.errors).length > 0) return;

                        try {
                            if (this.editingId) {
                                const res = await window.apiRequest(`/users/${this.editingId}`, 'PUT', this.form);
                                const idx = this.items.findIndex(i => i.id === this.editingId);
                                if (idx !== -1) this.items[idx] = res.item;
                                window.notify('success', 'Pengguna Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('users.store')), 'POST', this.form);
                                this.items.unshift(res.item);
                                window.notify('success', 'Pengguna Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'user-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Pengguna', err.message);
                        }
                    },

                    async deleteUser() {
                        if (!this.deletingUser) return;
                        try {
                            const res = await window.apiRequest(`/users/${this.deletingUser.id}`, 'DELETE');
                            this.items = this.items.filter(i => i.id !== this.deletingUser.id);
                            this.$dispatch('close-modal', 'user-delete');
                            window.notify('warning', 'Pengguna Dihapus', res.message);
                        } catch (err) {
                            this.$dispatch('close-modal', 'user-delete');
                            window.notify('error', 'Tidak Dapat Menghapus', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
