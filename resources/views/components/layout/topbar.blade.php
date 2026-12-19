@php
    $authUser = auth()->user();
    $userName = $authUser?->name ?? 'Pengguna';
    $userRoles = $authUser?->roles?->pluck('name')->implode(', ') ?: 'Pengguna';
    $parts = preg_split('/\s+/', trim($userName)) ?: ['U'];
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));

    $liveNotifications = [];
    if ($authUser) {
        if ($authUser->hasPermission('payments.verify')) {
            $pendingPayCount = \App\Models\Payment::query()->where('status', 'Menunggu Verifikasi')->count();
            if ($pendingPayCount > 0) {
                $liveNotifications[] = [
                    'id' => 'pay-pending',
                    'title' => "{$pendingPayCount} Pembayaran Menunggu Verifikasi",
                    'desc' => 'Buka Catatan Pembayaran untuk verifikasi lunas oleh Admin.',
                    'time' => 'Real-time DB',
                    'unread' => true,
                ];
            }
        }
        if ($authUser->hasPermission('mikrotik.view')) {
            $downRouters = \App\Models\MikrotikRouter::query()->where('status', 'Terputus')->count();
            if ($downRouters > 0) {
                $liveNotifications[] = [
                    'id' => 'rtr-down',
                    'title' => "{$downRouters} Router MikroTik Terputus",
                    'desc' => 'Periksa status koneksi router pada modul Mikrotik.',
                    'time' => 'Real-time DB',
                    'unread' => true,
                ];
            }
        }
        if ($authUser->hasPermission('tickets.view')) {
            $openTkt = \App\Models\Ticket::query()->whereIn('status', ['Baru', 'Diproses', 'Menunggu'])->count();
            if ($openTkt > 0) {
                $liveNotifications[] = [
                    'id' => 'tkt-open',
                    'title' => "{$openTkt} Tiket Gangguan Aktif",
                    'desc' => 'Tiket keluhan pelanggan membutuhkan tindak lanjut.',
                    'time' => 'Real-time DB',
                    'unread' => true,
                ];
            }
        }
    }
@endphp

<header class="no-print sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 backdrop-blur px-4 sm:px-6">
    {{-- Kiri: Toggle Sidebar & Breadcrumb --}}
    <div class="flex items-center gap-3 min-w-0 shrink-0">
        <button
            type="button"
            @click="sidebarOpen = true"
            aria-label="Buka menu navigasi"
            class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 hover:text-navy-900 lg:hidden cursor-pointer shrink-0"
        >
            <x-lucide-menu class="w-5 h-5" />
        </button>

        <button
            type="button"
            @click="sidebarCollapsed = !sidebarCollapsed"
            aria-label="Ubah lebar sidebar"
            class="hidden lg:inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 hover:text-navy-900 transition-colors cursor-pointer shrink-0"
        >
            <span x-show="!sidebarCollapsed">
                <x-lucide-panel-left-close class="w-4 h-4" />
            </span>
            <span x-show="sidebarCollapsed" x-cloak>
                <x-lucide-panel-left-open class="w-4 h-4" />
            </span>
        </button>

        @hasSection('breadcrumb')
            <div class="hidden xl:flex items-center min-w-0 truncate">
                @yield('breadcrumb')
            </div>
        @endif
    </div>

    {{-- Tengah: Pencarian Rapi "Cari sesuatu..." --}}
    <div class="hidden md:flex flex-1 justify-center px-2">
        @if ($authUser?->hasPermission('customers.view'))
            <form
                action="{{ route('customers.index') }}"
                method="GET"
                x-data
                @keydown.window.ctrl.k.prevent="$refs.globalSearch.focus()"
                @keydown.window.meta.k.prevent="$refs.globalSearch.focus()"
                class="relative w-full max-w-md"
            >
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <x-lucide-search class="w-4 h-4" />
                </span>
                <input
                    x-ref="globalSearch"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari sesuatu..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-16 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 transition"
                />
                <kbd class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-400">
                    Ctrl K
                </kbd>
            </form>
        @endif
    </div>

    {{-- Kanan: Notifikasi, Mode Tema (Terang / Gelap / Bawaan), & Profil --}}
    <div class="flex items-center gap-2 shrink-0">
        {{-- Dropdown Notifikasi --}}
        <div
            x-data="{
                open: false,
                notifications: @js($liveNotifications),
                get unreadCount() {
                    return this.notifications.filter(n => n.unread).length;
                },
                markAllRead() {
                    this.notifications = this.notifications.map(n => ({ ...n, unread: false }));
                    window.notify('success', 'Notifikasi diperbarui', 'Semua notifikasi ditandai sudah dibaca.');
                }
            }"
            @keydown.escape.window="open = false"
            @click.outside="open = false"
            class="relative"
        >
            <button
                type="button"
                @click="open = !open"
                aria-label="Notifikasi"
                class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-navy-900 transition-colors cursor-pointer"
            >
                <x-lucide-bell class="w-4 h-4" />
                <span
                    x-show="unreadCount > 0"
                    x-cloak
                    x-text="unreadCount"
                    class="absolute -top-1 -right-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white"
                ></span>
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 z-40 mt-2 w-80 sm:w-96 origin-top-right rounded-2xl bg-white border border-slate-200 shadow-dropdown overflow-hidden"
            >
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Notifikasi</p>
                        <p class="text-xs text-slate-500">
                            <span x-text="unreadCount"></span> belum dibaca
                        </p>
                    </div>
                    <button
                        type="button"
                        x-show="unreadCount > 0"
                        @click="markAllRead()"
                        class="text-xs font-medium text-brand-600 hover:text-brand-700 cursor-pointer"
                    >
                        Tandai semua dibaca
                    </button>
                </div>

                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                    <template x-if="notifications.length === 0">
                        <div class="px-4 py-6 text-center text-xs text-slate-500">
                            Tidak ada notifikasi sistem saat ini.
                        </div>
                    </template>
                    <template x-for="notif in notifications" :key="notif.id">
                        <div
                            @click="notif.unread = false"
                            class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition-colors cursor-pointer"
                            :class="notif.unread ? 'bg-navy-50/40' : ''"
                        >
                            <span
                                class="mt-1.5 h-2 w-2 rounded-full shrink-0"
                                :class="notif.unread ? 'bg-brand-600' : 'bg-slate-300'"
                            ></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-slate-900" x-text="notif.title"></p>
                                <p class="mt-0.5 text-xs text-slate-600 line-clamp-2" x-text="notif.desc"></p>
                                <p class="mt-1 text-[11px] text-slate-400" x-text="notif.time"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Mode Tampilan: Klik langsung Matahari (Light) atau Bulan (Gelap) --}}
        <div
            x-data="{
                mode: localStorage.getItem('jetsnet_theme') === 'dark' ? 'dark' : 'light',
                setMode(val) {
                    this.mode = val === 'dark' ? 'dark' : 'light';
                    window.applyJetsnetTheme(this.mode);
                }
            }"
            @jetsnet-theme-changed.window="mode = $event.detail.mode"
            role="group"
            aria-label="Pilih mode tampilan"
            class="inline-flex h-9 items-center gap-0.5 rounded-xl border border-slate-200 bg-slate-100 p-0.5 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <button
                type="button"
                @click="setMode('light')"
                title="Mode Light"
                aria-label="Mode Light"
                :aria-pressed="mode === 'light'"
                class="inline-flex h-7.5 w-8 items-center justify-center rounded-lg transition-colors cursor-pointer"
                :class="mode === 'light'
                    ? 'bg-white text-amber-500 shadow-xs'
                    : 'text-slate-500 hover:text-slate-800 dark:text-zinc-400 dark:hover:text-white'"
            >
                <x-lucide-sun class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="setMode('dark')"
                title="Mode Gelap"
                aria-label="Mode Gelap"
                :aria-pressed="mode === 'dark'"
                class="inline-flex h-7.5 w-8 items-center justify-center rounded-lg transition-colors cursor-pointer"
                :class="mode === 'dark'
                    ? 'bg-zinc-800 text-blue-400 shadow-xs'
                    : 'text-slate-500 hover:text-slate-800 dark:text-zinc-400 dark:hover:text-white'"
            >
                <x-lucide-moon class="w-4 h-4" />
            </button>
        </div>

        {{-- Dropdown Profil Pengguna --}}
        <x-ui.dropdown align="right" width="w-60">
            <x-slot:trigger>
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-2.5 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-navy-900 text-xs font-semibold text-white">
                        {{ $initials }}
                    </span>
                    <div class="hidden lg:block text-left leading-tight">
                        <p class="text-xs font-semibold text-slate-900 max-w-[120px] truncate">{{ $userName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $userRoles }}</p>
                    </div>
                    <x-lucide-chevron-down class="w-3.5 h-3.5 text-slate-400" />
                </button>
            </x-slot:trigger>

            <div class="px-3.5 py-2.5 border-b border-slate-100">
                <p class="text-xs font-semibold text-slate-900 truncate">{{ $userName }}</p>
                <p class="text-[11px] text-slate-500 truncate">{{ $userRoles }} &bull; {{ $authUser?->username }}</p>
            </div>

            @if ($authUser?->hasRole('pelanggan') && $authUser->roles->count() === 1)
                <x-ui.dropdown-item :href="route('portal.index')" icon="home">
                    Portal Pelanggan
                </x-ui.dropdown-item>
            @endif

            @if ($authUser?->hasPermission('settings.manage'))
                <x-ui.dropdown-item :href="route('settings.index')" icon="settings">
                    Pengaturan Sistem
                </x-ui.dropdown-item>
            @endif

            @if ($authUser?->hasPermission('users.manage'))
                <x-ui.dropdown-item :href="route('users.index')" icon="shield-check">
                    Pengguna &amp; Role
                </x-ui.dropdown-item>
            @endif

            <div class="my-1 border-t border-slate-100"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-sm font-medium transition-colors text-left cursor-pointer text-red-600 hover:bg-red-50 hover:text-red-700"
                >
                    <x-lucide-log-out class="w-4 h-4 shrink-0 opacity-75" />
                    <span class="truncate">Keluar</span>
                </button>
            </form>
        </x-ui.dropdown>
    </div>
</header>
