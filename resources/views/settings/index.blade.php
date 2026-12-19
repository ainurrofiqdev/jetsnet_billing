@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('dashboard.index')],
        ['label' => 'Pengaturan'],
    ]" />
@endsection

@section('content')
    <div x-data="settingsPage(@js($settings), @js($notifPrefs), @js($userProfile))" class="space-y-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Pengaturan Aplikasi</h1>
            <p class="mt-1 text-sm text-slate-500">
                Konfigurasi profil perusahaan ISP, informasi kontak, logo, format invoice, notifikasi, dan profil akun Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Menu Pengaturan --}}
            <aside class="lg:col-span-1">
                <div class="rounded-xl bg-white border border-slate-200 p-3 shadow-card space-y-1">
                    <button type="button" @click="section = 'company'" :class="menuClass('company')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-building-2 class="w-4 h-4 shrink-0" />
                        <span>Profil Perusahaan ISP</span>
                    </button>
                    <button type="button" @click="section = 'contact'" :class="menuClass('contact')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-phone class="w-4 h-4 shrink-0" />
                        <span>Informasi Kontak</span>
                    </button>
                    <button type="button" @click="section = 'logo'" :class="menuClass('logo')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-image class="w-4 h-4 shrink-0" />
                        <span>Logo Perusahaan</span>
                    </button>
                    <button type="button" @click="section = 'invoice'" :class="menuClass('invoice')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-file-text class="w-4 h-4 shrink-0" />
                        <span>Pengaturan Invoice</span>
                    </button>
                    <button type="button" @click="section = 'notifications'" :class="menuClass('notifications')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-bell-ring class="w-4 h-4 shrink-0" />
                        <span>Pengaturan Notifikasi</span>
                    </button>
                    <button type="button" @click="section = 'profile'" :class="menuClass('profile')" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs sm:text-sm cursor-pointer">
                        <x-lucide-user class="w-4 h-4 shrink-0" />
                        <span>Profil Pengguna</span>
                    </button>
                </div>
            </aside>

            {{-- Form Pengaturan --}}
            <div class="lg:col-span-3 rounded-xl bg-white border border-slate-200 p-5 sm:p-6 shadow-card">
                {{-- 1. Profil Perusahaan --}}
                <form x-show="section === 'company'" @submit.prevent="save('Profil Perusahaan ISP')" class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Profil Perusahaan ISP</h2>
                        <p class="text-xs text-slate-500">Identitas resmi perusahaan yang tampil pada dokumen tagihan dan laporan.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Badan Usaha</label>
                            <input type="text" x-model="form.company_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Brand</label>
                            <input type="text" x-model="form.brand_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">NPWP Perusahaan</label>
                            <input type="text" x-model="form.npwp" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Zona Waktu</label>
                            <select x-model="form.timezone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                                <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                                <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tagline Layanan</label>
                        <input type="text" x-model="form.tagline" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Kantor Pusat</label>
                        <textarea rows="2" x-model="form.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save">Simpan Profil Perusahaan</x-ui.button>
                    </div>
                </form>

                {{-- 2. Informasi Kontak --}}
                <form x-show="section === 'contact'" x-cloak @submit.prevent="save('Informasi Kontak')" class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Informasi Kontak</h2>
                        <p class="text-xs text-slate-500">Nomor layanan pelanggan, hotline NOC, dan email resmi penagihan.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Telepon Kantor / CS</label>
                            <input type="text" x-model="form.phone" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">WhatsApp NOC / Gangguan</label>
                            <input type="text" x-model="form.whatsapp_noc" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email Billing</label>
                            <input type="email" x-model="form.billing_email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Website</label>
                            <input type="url" x-model="form.website" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div class="pt-2 flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save">Simpan Informasi Kontak</x-ui.button>
                    </div>
                </form>

                {{-- 3. Logo Perusahaan --}}
                <div x-show="section === 'logo'" x-cloak class="space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Logo Perusahaan</h2>
                        <p class="text-xs text-slate-500">Pratinjau logo yang digunakan pada sidebar dan kop invoice cetak.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                        <div class="flex h-24 w-24 items-center justify-center rounded-2xl border border-slate-200 bg-navy-900 text-white overflow-hidden shrink-0">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Preview Logo" class="h-full w-full object-contain bg-white p-2" />
                            </template>
                            <template x-if="!logoPreview">
                                <x-lucide-wifi class="w-10 h-10" />
                            </template>
                        </div>

                        <div class="space-y-2.5">
                            <input type="file" accept="image/*" @change="handleLogoUpload($event)" class="block text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-navy-900 hover:file:bg-navy-100" />
                            <p class="text-xs text-slate-500">Format PNG/SVG/JPG maksimal 2 MB. Pratinjau berjalan langsung di browser.</p>
                            <div class="flex gap-2">
                                <x-ui.button variant="outline" size="sm" @click="logoPreview = null; notify('info', 'Logo Direset', 'Kembali menggunakan ikon default JetsNet.')">Reset Default</x-ui.button>
                                <x-ui.button variant="primary" size="sm" icon="save" @click="save('Logo Perusahaan')">Simpan Logo</x-ui.button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. Pengaturan Invoice --}}
                <form x-show="section === 'invoice'" x-cloak @submit.prevent="save('Pengaturan Invoice')" class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Pengaturan Invoice</h2>
                        <p class="text-xs text-slate-500">Format penomoran tagihan, tanggal jatuh tempo standar, dan informasi rekening bank.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Prefix Nomor Invoice</label>
                            <input type="text" x-model="form.invoice_prefix" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Jatuh Tempo</label>
                            <input type="number" min="1" max="28" x-model="form.default_due_day" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">PPN (%)</label>
                            <input type="number" min="0" max="20" x-model="form.tax_percent" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Daftar Rekening Bank Pembayaran</label>
                        <textarea rows="3" x-model="form.bank_info" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Kaki Invoice</label>
                        <textarea rows="2" x-model="form.invoice_footer" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save">Simpan Pengaturan Invoice</x-ui.button>
                    </div>
                </form>

                {{-- 5. Pengaturan Notifikasi --}}
                <div x-show="section === 'notifications'" x-cloak class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Pengaturan Notifikasi</h2>
                        <p class="text-xs text-slate-500">Atur pemicu pengingat tagihan dan peringatan operasional jaringan.</p>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <template x-for="(item, key) in notifPrefs" :key="key">
                            <div class="flex items-center justify-between gap-4 py-3.5">
                                <div>
                                    <p class="text-sm font-medium text-slate-900" x-text="item.label"></p>
                                    <p class="text-xs text-slate-500" x-text="item.desc"></p>
                                </div>
                                <button
                                    type="button"
                                    @click="item.enabled = !item.enabled"
                                    :class="item.enabled ? 'bg-navy-900' : 'bg-slate-200'"
                                    class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors cursor-pointer"
                                >
                                    <span
                                        :class="item.enabled ? 'translate-x-5' : 'translate-x-0.5'"
                                        class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform mt-0.5"
                                    ></span>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <x-ui.button variant="primary" icon="save" @click="save('Pengaturan Notifikasi')">Simpan Preferensi Notifikasi</x-ui.button>
                    </div>
                </div>

                {{-- 6. Profil Pengguna --}}
                <form x-show="section === 'profile'" x-cloak @submit.prevent="saveProfile()" class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Pengaturan Profil Pengguna</h2>
                        <p class="text-xs text-slate-500">Perbarui data akun yang sedang aktif pada sesi demo UI ini.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" x-model="profile.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" x-model="profile.email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                            <input type="password" x-model="profile.password" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                            <input type="password" x-model="profile.password_confirm" placeholder="Ulangi kata sandi baru" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <p x-show="profileError" x-text="profileError" class="text-xs text-red-600"></p>
                    <div class="pt-2 flex justify-end">
                        <x-ui.button type="submit" variant="primary" icon="save">Simpan Profil Saya</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('settingsPage', (settings, notifPrefs, userProfile) => ({
                    section: window.location.hash === '#profil' ? 'profile' : 'company',
                    form: settings,
                    logoPreview: null,
                    saving: false,
                    profileError: '',
                    profile: userProfile,
                    notifPrefs,

                    menuClass(key) {
                        return this.section === key
                            ? 'bg-navy-900 text-white font-semibold'
                            : 'text-slate-700 hover:bg-slate-50 font-medium';
                    },

                    handleLogoUpload(e) {
                        const file = e.target.files?.[0];
                        if (!file) return;
                        const reader = new FileReader();
                        reader.onload = (ev) => {
                            this.logoPreview = ev.target.result;
                            window.notify('info', 'Pratinjau Logo Siap', `Berkas ${file.name} berhasil dimuat.`);
                        };
                        reader.readAsDataURL(file);
                    },

                    async save(label) {
                        this.saving = true;
                        try {
                            const payload = {
                                ...this.form,
                                notif_due_reminder: this.notifPrefs.dueReminder?.enabled ?? true,
                                notif_payment_alert: this.notifPrefs.paymentAlert?.enabled ?? true,
                                notif_device_offline: this.notifPrefs.deviceOffline?.enabled ?? true,
                                notif_ticket_high: this.notifPrefs.ticketHigh?.enabled ?? true,
                            };
                            const res = await window.apiRequest(@js(route('settings.update')), 'PUT', payload);
                            window.notify('success', `${label} Tersimpan`, res.message);
                        } catch (err) {
                            window.notify('error', 'Gagal Menyimpan', err.message);
                        } finally {
                            this.saving = false;
                        }
                    },

                    async saveProfile() {
                        this.profileError = '';
                        if (this.profile.password && this.profile.password !== this.profile.password_confirm) {
                            this.profileError = 'Konfirmasi kata sandi tidak cocok.';
                            return;
                        }
                        this.saving = true;
                        try {
                            const res = await window.apiRequest(@js(route('settings.profile')), 'PUT', {
                                name: this.profile.name,
                                email: this.profile.email,
                                password: this.profile.password || null,
                            });
                            this.profile.password = '';
                            this.profile.password_confirm = '';
                            window.notify('success', 'Profil Diperbarui', res.message);
                        } catch (err) {
                            this.profileError = err.message;
                            window.notify('error', 'Gagal Memperbarui Profil', err.message);
                        } finally {
                            this.saving = false;
                        }
                    },
                }));
            });
        </script>
    @endpush
@endsection
