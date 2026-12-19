@extends('layouts.app')

@section('title', 'Detail Tiket ' . $ticket['id'])

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Tiket Gangguan', 'url' => route('tickets.index')],
        ['label' => $ticket['id']],
    ]" />
@endsection

@section('content')
    <div x-data="ticketDetailPage(@js($ticket), @js($technicians))" class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-bold text-slate-900 font-mono" x-text="ticket.id"></h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20" x-text="ticket.status"></span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold bg-red-50 text-red-700" x-text="'Prioritas: ' + ticket.priority"></span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    <strong class="text-slate-800" x-text="ticket.customer_name"></strong> &bull;
                    <span class="font-mono" x-text="ticket.subscription_id"></span> &bull;
                    Dilaporkan <span x-text="ticket.reported_at"></span>
                </p>
            </div>

            <x-ui.button variant="outline" size="sm" icon="arrow-left" :href="route('tickets.index')">
                Kembali ke Daftar Tiket
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Kolom Kiri: Keluhan & Timeline Penanganan --}}
            <div class="lg:col-span-2 space-y-5">
                <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400" x-text="ticket.category"></p>
                    <p class="text-sm text-slate-800 leading-relaxed" x-text="ticket.description"></p>
                </div>

                {{-- Tambah Catatan Penyelesaian --}}
                <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card space-y-3">
                    <h2 class="text-sm font-semibold text-slate-900">Tambah Catatan / Progres Penanganan</h2>
                    <form @submit.prevent="addNote()" class="space-y-3">
                        <textarea
                            rows="2"
                            x-model="noteText"
                            required
                            placeholder="Tuliskan hasil pengecekan redaman, penggantian kabel, atau konfirmasi pelanggan..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        ></textarea>
                        <div class="flex justify-end">
                            <x-ui.button type="submit" variant="primary" size="sm" icon="send">
                                Tambah ke Timeline
                            </x-ui.button>
                        </div>
                    </form>
                </div>

                {{-- Timeline Penanganan --}}
                <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 shadow-card">
                    <h2 class="text-base font-semibold text-slate-900 mb-5">Timeline Riwayat Penanganan</h2>
                    <div class="space-y-5 border-l-2 border-navy-200 pl-5">
                        <template x-for="(entry, idx) in ticket.timeline" :key="idx">
                            <div class="relative">
                                <span class="absolute -left-[27px] top-1 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-navy-900 ring-4 ring-white"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-navy-900" x-text="entry.actor"></p>
                                    <span class="text-[11px] text-slate-400" x-text="entry.time"></span>
                                </div>
                                <p class="mt-1 text-sm text-slate-700" x-text="entry.action"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Panel Kontrol Tiket --}}
            <div class="space-y-5">
                <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-card space-y-4">
                    <h2 class="text-sm font-semibold text-slate-900">Pengaturan Penanganan</h2>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Teknisi Bertugas</label>
                        <select x-model="selectedTech" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Belum Ditugaskan">Belum Ditugaskan</option>
                            <template x-for="tech in technicians" :key="tech">
                                <option :value="tech" x-text="tech"></option>
                            </template>
                        </select>
                        <x-ui.button class="mt-2 w-full" variant="outline" size="sm" icon="user-check" @click="assignTechnician()">
                            Simpan Penugasan Teknisi
                        </x-ui.button>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Prioritas</label>
                        <select x-model="selectedPriority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Rendah">Rendah</option>
                            <option value="Sedang">Sedang</option>
                            <option value="Tinggi">Tinggi</option>
                            <option value="Darurat">Darurat</option>
                        </select>
                        <x-ui.button class="mt-2 w-full" variant="outline" size="sm" @click="changePriority()">
                            Ubah Prioritas
                        </x-ui.button>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Status Tiket</label>
                        <select x-model="selectedStatus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="Baru">Baru</option>
                            <option value="Diproses">Diproses</option>
                            <option value="Menunggu">Menunggu</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Ditutup">Ditutup</option>
                        </select>
                        <x-ui.button class="mt-2 w-full" variant="primary" size="sm" icon="check" @click="updateStatus()">
                            Update Status Tiket
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('ticketDetailPage', (ticket, technicians) => ({
                    ticket,
                    technicians,
                    selectedTech: ticket.technician,
                    selectedPriority: ticket.priority,
                    selectedStatus: ticket.status,
                    noteText: '',

                    async assignTechnician() {
                        try {
                            const res = await window.apiRequest(`/tickets/${this.ticket.id}`, 'PATCH', { technician: this.selectedTech });
                            Object.assign(this.ticket, res.item);
                            window.notify('success', 'Teknisi Ditugaskan', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menugaskan Teknisi', err.message);
                        }
                    },

                    async changePriority() {
                        try {
                            const res = await window.apiRequest(`/tickets/${this.ticket.id}`, 'PATCH', { priority: this.selectedPriority });
                            Object.assign(this.ticket, res.item);
                            window.notify('info', 'Prioritas Diubah', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Prioritas', err.message);
                        }
                    },

                    async updateStatus() {
                        try {
                            const res = await window.apiRequest(`/tickets/${this.ticket.id}`, 'PATCH', { status: this.selectedStatus });
                            Object.assign(this.ticket, res.item);
                            window.notify('success', 'Status Diperbarui', res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Mengubah Status', err.message);
                        }
                    },

                    async addNote() {
                        if (!this.noteText.trim()) return;
                        try {
                            const res = await window.apiRequest(`/tickets/${this.ticket.id}`, 'PATCH', { note: this.noteText.trim() });
                            Object.assign(this.ticket, res.item);
                            this.noteText = '';
                            window.notify('success', 'Catatan Ditambahkan', 'Progres baru berhasil disimpan ke MySQL.');
                        } catch (err) {
                            window.notify('error', 'Gagal Menambah Catatan', err.message);
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
