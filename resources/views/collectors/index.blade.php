@extends('layouts.app')

@section('title', 'Manajemen Collector & Penagihan')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Collector & Penagihan'],
    ]" />
@endsection

@section('content')
    <div x-data="collectorsPage(@js($collectors), @js($tasks), @js($invoices), @js($customers))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Manajemen Collector &amp; Penagihan</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola petugas penagihan lapangan, penugasan tagihan, kunjungan, dan laporan hasil penagihan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" icon="clipboard-list" @click="openAssignTask()">
                    Tugaskan Tagihan
                </x-ui.button>
                <x-ui.button variant="primary" icon="user-plus" @click="openCreateCollector()">
                    Tambah Collector
                </x-ui.button>
            </div>
        </div>

        {{-- Tabs Utama --}}
        <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card">
            <x-ui.tabs
                :tabs="[
                    ['id' => 'tasks', 'label' => 'Tugas Penagihan Lapangan', 'icon' => 'navigation', 'badge' => count($tasks)],
                    ['id' => 'collectors', 'label' => 'Daftar Collector', 'icon' => 'users', 'badge' => count($collectors)],
                ]"
                default="tasks"
            >
                {{-- Tab 1: Tugas Penagihan --}}
                <x-ui.tab-panel id="tasks">
                    <div class="space-y-4 pt-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="relative w-full sm:w-64">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-lucide-search class="w-4 h-4" />
                                </span>
                                <input type="text" x-model="taskSearch" @input="taskPage = 1" placeholder="Cari pelanggan, invoice, alamat..." class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-9 pr-3 text-xs sm:text-sm" />
                            </div>

                            <select x-model="collectorFilter" @change="taskPage = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Collector</option>
                                <template x-for="c in collectors" :key="c.id">
                                    <option :value="c.id" x-text="c.name"></option>
                                </template>
                            </select>

                            <select x-model="areaFilter" @change="taskPage = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Area</option>
                                <option value="Cikarang Barat">Cikarang Barat</option>
                                <option value="Cikarang Timur">Cikarang Timur</option>
                                <option value="Cikarang Selatan">Cikarang Selatan</option>
                                <option value="Tambun Selatan">Tambun Selatan</option>
                            </select>

                            <select x-model="taskStatusFilter" @change="taskPage = 1" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm">
                                <option value="">Semua Status Penagihan</option>
                                <option value="Belum Dikunjungi">Belum Dikunjungi</option>
                                <option value="Sudah Dikunjungi">Sudah Dikunjungi</option>
                                <option value="Berhasil Ditagih">Berhasil Ditagih</option>
                                <option value="Gagal Ditagih">Gagal Ditagih</option>
                                <option value="Janji Pembayaran">Janji Pembayaran</option>
                            </select>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Pelanggan &amp; Alamat</th>
                                        <th class="px-4 py-3">No. Invoice</th>
                                        <th class="px-4 py-3">Tunggakan</th>
                                        <th class="px-4 py-3">Jatuh Tempo</th>
                                        <th class="px-4 py-3">Collector</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="task in paginatedTasks" :key="task.id">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-slate-900" x-text="task.customer_name"></p>
                                                <p class="text-xs text-slate-500" x-text="task.address"></p>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-xs text-navy-900 whitespace-nowrap" x-text="task.invoice_number"></td>
                                            <td class="px-4 py-3 text-xs font-bold text-red-600 whitespace-nowrap" x-text="window.formatRupiah(task.amount)"></td>
                                            <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap" x-text="task.due_date"></td>
                                            <td class="px-4 py-3 text-xs font-medium text-slate-800 whitespace-nowrap" x-text="task.collector_name"></td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="taskBadgeClass(task.status)" x-text="task.status"></span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" @click="openTaskDetail(task)" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                        Detail
                                                    </button>
                                                    <button type="button" @click="openTaskUpdate(task)" class="rounded-lg bg-navy-900 px-2.5 py-1 text-xs font-medium text-white hover:bg-navy-800 cursor-pointer">
                                                        Update Kunjungan
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="filteredTasks.length === 0" x-cloak>
                                        <td colspan="7" class="p-6 text-center text-xs text-slate-500">Tidak ada tugas penagihan sesuai filter.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.tab-panel>

                {{-- Tab 2: Daftar Collector --}}
                <x-ui.tab-panel id="collectors">
                    <div class="overflow-x-auto rounded-xl border border-slate-200 mt-2">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">ID Collector</th>
                                    <th class="px-4 py-3">Nama</th>
                                    <th class="px-4 py-3">Telepon</th>
                                    <th class="px-4 py-3">Area Penagihan</th>
                                    <th class="px-4 py-3">Pelanggan</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="col in collectors" :key="col.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-mono text-xs font-semibold text-navy-900" x-text="col.id"></td>
                                        <td class="px-4 py-3 font-semibold text-slate-900" x-text="col.name"></td>
                                        <td class="px-4 py-3 text-xs text-slate-700" x-text="col.phone"></td>
                                        <td class="px-4 py-3 text-xs text-slate-600" x-text="col.area"></td>
                                        <td class="px-4 py-3 text-xs font-semibold text-slate-800" x-text="col.customer_count + ' pelanggan'"></td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                                :class="col.status === 'Aktif' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-slate-100 text-slate-600'"
                                                x-text="col.status"
                                            ></span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" @click="openCollectorDetail(col)" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-50 cursor-pointer">Detail</button>
                                                <button type="button" @click="openEditCollector(col)" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50 cursor-pointer"><x-lucide-pencil class="w-3.5 h-3.5" /></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </x-ui.tab-panel>
            </x-ui.tabs>
        </div>

        {{-- Modal Tambah/Edit Collector --}}
        <x-ui.modal name="collector-form" title="Formulir Data Collector" maxWidth="md">
            <form id="collector-form-el" @submit.prevent="saveCollector()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Collector <span class="text-red-500">*</span></label>
                    <input type="text" x-model="colForm.name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                        <input type="text" x-model="colForm.phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                        <select x-model="colForm.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Area Penagihan</label>
                    <input type="text" x-model="colForm.area" placeholder="Contoh: Cikarang Utara" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'collector-form')">Batal</x-ui.button>
                <x-ui.button type="submit" form="collector-form-el" variant="primary" icon="check">Simpan Collector</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail Collector + Penugasan Pelanggan --}}
        <x-ui.modal name="collector-detail" title="Detail Collector & Penugasan" maxWidth="md">
            <template x-if="activeCollector">
                <div class="space-y-4 text-sm">
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1">
                        <p class="font-mono text-xs text-navy-900" x-text="activeCollector.id"></p>
                        <h3 class="text-base font-bold text-slate-900" x-text="activeCollector.name"></h3>
                        <p class="text-xs text-slate-600" x-text="activeCollector.area + ' • ' + activeCollector.phone"></p>
                        <p class="text-xs text-emerald-700 font-semibold pt-1" x-text="'Tertagih bulan ini: ' + window.formatRupiah(activeCollector.collected_month)"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tugaskan Pelanggan Tambahan</label>
                        <div class="flex gap-2">
                            <select x-model="assignCustomerId" class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                                <option value="">Pilih pelanggan...</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c['id'] }}">{{ $c['name'] }} ({{ $c['id'] }})</option>
                                @endforeach
                            </select>
                            <x-ui.button size="sm" variant="primary" @click="assignCustomerToCollector()">Tugaskan</x-ui.button>
                        </div>
                    </div>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'collector-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Tugaskan Tagihan Baru --}}
        <x-ui.modal name="task-assign" title="Tugaskan Penagihan Invoice" maxWidth="md">
            <form id="task-assign-form" @submit.prevent="createTask()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Invoice</label>
                    <select x-model="taskForm.invoice_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih invoice...</option>
                        @foreach ($invoices as $inv)
                            <option value="{{ $inv['invoice_number'] }}">{{ $inv['invoice_number'] }} — {{ $inv['customer_name'] }} (Rp {{ number_format($inv['total'], 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Collector Bertugas</label>
                    <select x-model="taskForm.collector_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <template x-for="c in collectors" :key="c.id">
                            <option :value="c.id" x-text="c.name + ' (' + c.area + ')'"></option>
                        </template>
                    </select>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'task-assign')">Batal</x-ui.button>
                <x-ui.button type="submit" form="task-assign-form" variant="primary" icon="check">Tugaskan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Detail Tugas & Riwayat --}}
        <x-ui.modal name="task-detail" title="Detail & Riwayat Penagihan" maxWidth="md">
            <template x-if="activeTask">
                <div class="space-y-4 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-1">
                        <div class="flex justify-between">
                            <span class="font-mono font-bold text-navy-900" x-text="activeTask.invoice_number"></span>
                            <span class="font-bold text-red-600" x-text="window.formatRupiah(activeTask.amount)"></span>
                        </div>
                        <p class="text-sm font-bold text-slate-900" x-text="activeTask.customer_name"></p>
                        <p class="text-slate-600" x-text="activeTask.address"></p>
                        <p class="pt-1 text-slate-700"><strong>Catatan terakhir:</strong> <span x-text="activeTask.visit_note"></span></p>
                    </div>
                    <div>
                        <p class="font-semibold text-slate-800 mb-2">Riwayat Kunjungan</p>
                        <div class="space-y-2.5 border-l-2 border-navy-200 pl-3">
                            <template x-for="(h, i) in activeTask.history" :key="i">
                                <div>
                                    <p class="text-[11px] text-slate-400" x-text="h.time"></p>
                                    <p class="text-slate-700" x-text="h.note"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
            <x-slot:footer>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'task-detail')">Tutup</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal Update Status Penagihan Lapangan --}}
        <x-ui.modal name="task-update" title="Update Hasil Kunjungan Penagihan" maxWidth="md">
            <form id="task-update-form" @submit.prevent="saveTaskUpdate()" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status Penagihan</label>
                    <select x-model="updateForm.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="Belum Dikunjungi">Belum Dikunjungi</option>
                        <option value="Sudah Dikunjungi">Sudah Dikunjungi</option>
                        <option value="Berhasil Ditagih">Berhasil Ditagih</option>
                        <option value="Gagal Ditagih">Gagal Ditagih</option>
                        <option value="Janji Pembayaran">Janji Pembayaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Hasil Kunjungan <span class="text-red-500">*</span></label>
                    <textarea rows="3" x-model="updateForm.visit_note" required placeholder="Tuliskan hasil kunjungan atau tanggal janji bayar..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <x-ui.button variant="outline" @click="$dispatch('close-modal', 'task-update')">Batal</x-ui.button>
                <x-ui.button type="submit" form="task-update-form" variant="primary" icon="check">Simpan Laporan</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('collectorsPage', (collectors, tasks, invoices, customers) => ({
                    collectors,
                    tasks,
                    invoices,
                    customers,
                    taskSearch: '',
                    collectorFilter: '',
                    areaFilter: '',
                    taskStatusFilter: '',
                    taskPage: 1,
                    activeCollector: null,
                    editingColId: null,
                    assignCustomerId: '',
                    activeTask: null,
                    colForm: { name: '', phone: '', area: '', status: 'Aktif' },
                    taskForm: { invoice_number: '', collector_id: collectors[0]?.id || '' },
                    updateForm: { status: 'Sudah Dikunjungi', visit_note: '' },

                    get filteredTasks() {
                        const q = this.taskSearch.trim().toLowerCase();
                        return this.tasks.filter(t => {
                            const matchQ = !q || t.customer_name.toLowerCase().includes(q) || t.invoice_number.toLowerCase().includes(q) || t.address.toLowerCase().includes(q);
                            const matchCol = !this.collectorFilter || t.collector_id === this.collectorFilter;
                            const matchArea = !this.areaFilter || t.area === this.areaFilter;
                            const matchStatus = !this.taskStatusFilter || t.status === this.taskStatusFilter;
                            return matchQ && matchCol && matchArea && matchStatus;
                        });
                    },

                    get paginatedTasks() {
                        return this.filteredTasks;
                    },

                    openCreateCollector() {
                        this.editingColId = null;
                        this.colForm = { name: '', phone: '', area: '', status: 'Aktif' };
                        this.$dispatch('open-modal', 'collector-form');
                    },

                    openEditCollector(col) {
                        this.editingColId = col.id;
                        this.colForm = { ...col };
                        this.$dispatch('open-modal', 'collector-form');
                    },

                    openCollectorDetail(col) {
                        this.activeCollector = col;
                        this.assignCustomerId = '';
                        this.$dispatch('open-modal', 'collector-detail');
                    },

                    assignCustomerToCollector() {
                        if (!this.assignCustomerId || !this.activeCollector) return;
                        this.activeCollector.customer_count++;
                        window.notify('success', 'Pelanggan Ditugaskan', `Pelanggan ${this.assignCustomerId} ditambahkan ke ${this.activeCollector.name}.`);
                        this.assignCustomerId = '';
                    },

                    async saveCollector() {
                        if (!this.colForm.name.trim()) return;
                        try {
                            if (this.editingColId) {
                                const res = await window.apiRequest(`/collectors/${this.editingColId}`, 'PUT', this.colForm);
                                const idx = this.collectors.findIndex(c => c.id === this.editingColId);
                                if (idx !== -1) this.collectors[idx] = { ...this.collectors[idx], ...res.item };
                                window.notify('success', 'Collector Diperbarui', res.message);
                            } else {
                                const res = await window.apiRequest(@js(route('collectors.store')), 'POST', this.colForm);
                                this.collectors.push(res.item);
                                window.notify('success', 'Collector Ditambahkan', res.message);
                            }
                            this.$dispatch('close-modal', 'collector-form');
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Collector', err.message);
                        }
                    },

                    openAssignTask() {
                        this.taskForm = { invoice_number: '', collector_id: this.collectors[0]?.id || '' };
                        this.$dispatch('open-modal', 'task-assign');
                    },

                    async createTask() {
                        if (!this.taskForm.invoice_number || !this.taskForm.collector_id) return;
                        try {
                            const res = await window.apiRequest(@js(route('collectors.tasks.store')), 'POST', this.taskForm);
                            this.tasks.unshift(res.item);
                            this.$dispatch('close-modal', 'task-assign');
                            window.notify('success', 'Tugas Penagihan Dibuat', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menugaskan Tagihan', err.message);
                        }
                    },

                    openTaskDetail(task) { this.activeTask = task; this.$dispatch('open-modal', 'task-detail'); },
                    openTaskUpdate(task) { this.activeTask = task; this.updateForm = { status: task.status, visit_note: task.visit_note }; this.$dispatch('open-modal', 'task-update'); },

                    async saveTaskUpdate() {
                        if (!this.activeTask) return;
                        try {
                            const res = await window.apiRequest(`/collectors/tasks/${this.activeTask.id}`, 'PATCH', this.updateForm);
                            Object.assign(this.activeTask, res.item);
                            this.$dispatch('close-modal', 'task-update');
                            window.notify('success', 'Kunjungan Diperbarui', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan Kunjungan', err.message);
                        }
                    },

                    taskBadgeClass(status) {
                        return {
                            'Berhasil Ditagih': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                            'Sudah Dikunjungi': 'bg-blue-50 text-blue-700 ring-1 ring-blue-600/20',
                            'Janji Pembayaran': 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                            'Gagal Ditagih': 'bg-red-50 text-red-700 ring-1 ring-red-600/20',
                            'Belum Dikunjungi': 'bg-slate-100 text-slate-700 ring-1 ring-slate-600/15',
                        }[status] || 'bg-slate-100 text-slate-700';
                    },
                }));
            });
        </script>
    @endpush
@endsection
