@php
    $authUser = auth()->user();
    $isCustomerOnly = $authUser && $authUser->hasRole('pelanggan') && $authUser->roles->count() === 1;
    $activeRoleLabel = $authUser?->roles->pluck('name')->implode(', ') ?: 'Pengguna';
    $openTicketsCount = ($authUser && $authUser->hasPermission('tickets.view') && ! $isCustomerOnly)
        ? \App\Models\Ticket::query()->whereIn('status', ['Baru', 'Diproses', 'Menunggu'])->count()
        : 0;
@endphp

{{-- Mobile Backdrop --}}
<div
    x-show="sidebarOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="sidebarOpen = false"
    class="no-print fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
></div>

{{-- Sidebar --}}
<aside
    :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        sidebarCollapsed ? 'lg:w-[74px]' : 'lg:w-64'
    ]"
    class="no-print fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-white border-r border-slate-200 transition-all duration-200 ease-out"
>
    {{-- Brand Header --}}
    <div
        :class="sidebarCollapsed ? 'lg:justify-center lg:px-3' : 'justify-between px-4'"
        class="flex h-16 shrink-0 items-center border-b border-slate-200"
    >
        <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 p-1 shadow-xs overflow-hidden">
                <img src="{{ asset('images/jetsnet-logo.png') }}" alt="JetsNet" class="h-full w-full object-contain dark:hidden">
                <img src="{{ asset('images/jetsnet-logo-white.png') }}" alt="JetsNet" class="hidden h-full w-full object-contain dark:block">
            </div>
            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0">
                <p class="text-sm font-bold tracking-tight text-slate-900 dark:text-white truncate">JetsNet</p>
                <p class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400 truncate">PT Jember Teknologi Solusi</p>
            </div>
        </a>

        <button
            type="button"
            @click="sidebarOpen = false"
            aria-label="Tutup menu"
            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 lg:hidden cursor-pointer"
        >
            <x-lucide-x class="w-5 h-5" />
        </button>
    </div>

    {{-- Menu Navigasi Sesuai Role --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-2.5">
        @if ($isCustomerOnly)
            <x-layout.nav-item
                :href="route('portal.index')"
                icon="home"
                label="Portal Saya"
                :active="request()->routeIs('portal.*')"
            />
            <x-layout.nav-item
                :href="route('portal.index') . '#layanan'"
                icon="wifi"
                label="Layanan Saya"
                :active="false"
            />
            <x-layout.nav-item
                :href="route('portal.index') . '#tagihan'"
                icon="receipt"
                label="Tagihan & Bayar"
                :active="false"
            />
            <x-layout.nav-item
                :href="route('portal.index') . '#tiket'"
                icon="life-buoy"
                label="Tiket Gangguan"
                :active="false"
            />
        @else
            {{-- Dashboard --}}
            @if ($authUser?->hasPermission('dashboard.view'))
                <x-layout.nav-item
                    :href="route('dashboard.index')"
                    icon="layout-dashboard"
                    label="Dashboard"
                    :active="request()->routeIs('dashboard.*')"
                />
            @endif

            {{-- Mikrotik (7 Submenu) --}}
            @if ($authUser?->hasPermission('mikrotik.view'))
                @php $mikrotikActive = request()->routeIs('network.mikrotik.*'); @endphp
                <div x-data="{ open: {{ $mikrotikActive ? 'true' : 'false' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        title="Mikrotik"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
                        class="sidebar-nav-item group relative flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors cursor-pointer {{ $mikrotikActive ? 'is-active' : '' }}"
                    >
                        @if ($mikrotikActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
                        @endif
                        <x-lucide-network class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors" />
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="flex-1 text-left truncate">Mikrotik</span>
                        <x-lucide-chevron-down
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="w-3.5 h-3.5 shrink-0 opacity-60 transition-transform duration-150"
                            ::class="open ? 'rotate-0' : '-rotate-90'"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                        class="ml-5 border-l border-slate-200 pl-3 space-y-0.5"
                    >
                        <a href="{{ route('network.mikrotik.routers') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.routers') ? 'is-active' : '' }}">Router</a>
                        <a href="{{ route('network.mikrotik.monitor') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.monitor') ? 'is-active' : '' }}">Monitor Router</a>
                        <a href="{{ route('network.mikrotik.customers') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.customers') ? 'is-active' : '' }}">Status Pelanggan</a>
                        <a href="{{ route('network.mikrotik.arp') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.arp') ? 'is-active' : '' }}">Status ARP</a>
                        <a href="{{ route('network.mikrotik.isolir') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.isolir') ? 'is-active' : '' }}">Profile Isolir</a>
                        <a href="{{ route('network.mikrotik.profiles') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.profiles') ? 'is-active' : '' }}">PPP Profiles</a>
                        <a href="{{ route('network.mikrotik.users') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.mikrotik.users') ? 'is-active' : '' }}">PPP Users</a>
                    </div>
                </div>
            @endif

            {{-- Pelanggan --}}
            @if ($authUser?->hasPermission('customers.view'))
                @php $customerMenuActive = request()->routeIs('customers.*'); @endphp
                <div x-data="{ open: {{ $customerMenuActive ? 'true' : 'true' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        title="Pelanggan"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
                        class="sidebar-nav-item group relative flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors cursor-pointer {{ $customerMenuActive ? 'is-active' : '' }}"
                    >
                        @if ($customerMenuActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
                        @endif
                        <x-lucide-users class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors" />
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="flex-1 text-left truncate">Pelanggan</span>
                        <x-lucide-chevron-down
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="w-3.5 h-3.5 shrink-0 opacity-60 transition-transform duration-150"
                            ::class="open ? 'rotate-0' : '-rotate-90'"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                        class="ml-5 border-l border-slate-200 pl-3 space-y-0.5"
                    >
                        <a href="{{ route('customers.aktif') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('customers.aktif') || request()->routeIs('customers.index') ? 'is-active' : '' }}">Aktif</a>
                        <a href="{{ route('customers.isolir') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('customers.isolir') ? 'is-active' : '' }}">Isolir</a>
                        <a href="{{ route('customers.nonaktif') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('customers.nonaktif') ? 'is-active' : '' }}">Nonaktif</a>
                    </div>
                </div>
            @endif

            {{-- Layanan --}}
            @if ($authUser?->hasPermission('subscriptions.view') || $authUser?->hasPermission('packages.view'))
                @php $layananActive = request()->routeIs('subscriptions.*', 'packages.*'); @endphp
                <div x-data="{ open: {{ $layananActive ? 'true' : 'true' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        title="Layanan"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
                        class="sidebar-nav-item group relative flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors cursor-pointer {{ $layananActive ? 'is-active' : '' }}"
                    >
                        @if ($layananActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
                        @endif
                        <x-lucide-layers class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors" />
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="flex-1 text-left truncate">Layanan</span>
                        <x-lucide-chevron-down
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="w-3.5 h-3.5 shrink-0 opacity-60 transition-transform duration-150"
                            ::class="open ? 'rotate-0' : '-rotate-90'"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                        class="ml-5 border-l border-slate-200 pl-3 space-y-0.5"
                    >
                        @if ($authUser?->hasPermission('subscriptions.view'))
                            <a href="{{ route('subscriptions.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('subscriptions.*') ? 'is-active' : '' }}">Langganan</a>
                        @endif
                        @if ($authUser?->hasPermission('packages.view'))
                            <a href="{{ route('packages.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('packages.*') ? 'is-active' : '' }}">Paket Internet</a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Keuangan --}}
            @if ($authUser?->hasPermission('billing.view') || $authUser?->hasPermission('expenses.view') || $authUser?->hasPermission('expenses.manage') || $authUser?->hasPermission('payments.view') || $authUser?->hasPermission('collectors.view'))
                @php $keuanganActive = request()->routeIs('billing.*', 'finance.*', 'payments.*', 'collectors.*'); @endphp
                <div x-data="{ open: {{ $keuanganActive ? 'true' : 'true' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        title="Keuangan"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
                        class="sidebar-nav-item group relative flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors cursor-pointer {{ $keuanganActive ? 'is-active' : '' }}"
                    >
                        @if ($keuanganActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
                        @endif
                        <x-lucide-wallet class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors" />
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="flex-1 text-left truncate">Keuangan</span>
                        <x-lucide-chevron-down
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="w-3.5 h-3.5 shrink-0 opacity-60 transition-transform duration-150"
                            ::class="open ? 'rotate-0' : '-rotate-90'"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                        class="ml-5 border-l border-slate-200 pl-3 space-y-0.5"
                    >
                        @if ($authUser?->hasPermission('billing.view'))
                            <a href="{{ route('billing.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('billing.index', 'billing.show') ? 'is-active' : '' }}">Invoice</a>
                            <a href="{{ route('billing.manual') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('billing.manual') ? 'is-active' : '' }}">Invoice Manual</a>
                        @endif
                        @if ($authUser?->hasPermission('expenses.view') || $authUser?->hasPermission('expenses.manage'))
                            <a href="{{ route('finance.expenses') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('finance.expenses') ? 'is-active' : '' }}">Pengeluaran</a>
                        @endif
                        @if ($authUser?->hasPermission('billing.view'))
                            <a href="{{ route('finance.arrears') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('finance.arrears') ? 'is-active' : '' }}">Tunggakan</a>
                        @endif
                        @if ($authUser?->hasPermission('payments.view'))
                            <a href="{{ route('payments.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('payments.*') ? 'is-active' : '' }}">Catatan Pembayaran</a>
                        @endif
                        @if ($authUser?->hasPermission('collectors.view'))
                            <a href="{{ route('collectors.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('collectors.*') ? 'is-active' : '' }}">Collector</a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Operasional --}}
            @if ($authUser?->hasPermission('tickets.view') || $authUser?->hasPermission('network.view'))
                @php $operasionalActive = request()->routeIs('tickets.*', 'network.index'); @endphp
                <div x-data="{ open: {{ $operasionalActive ? 'true' : 'false' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        title="Operasional"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
                        class="sidebar-nav-item group relative flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors cursor-pointer {{ $operasionalActive ? 'is-active' : '' }}"
                    >
                        @if ($operasionalActive)
                            <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
                        @endif
                        <x-lucide-activity class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors" />
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="flex-1 text-left truncate">Operasional</span>
                        <x-lucide-chevron-down
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="w-3.5 h-3.5 shrink-0 opacity-60 transition-transform duration-150"
                            ::class="open ? 'rotate-0' : '-rotate-90'"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                        class="ml-5 border-l border-slate-200 pl-3 space-y-0.5"
                    >
                        @if ($authUser?->hasPermission('tickets.view'))
                            <a href="{{ route('tickets.index') }}" class="sidebar-sub-item flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('tickets.*') ? 'is-active' : '' }}">
                                <span>Tiket Gangguan</span>
                                @if ($openTicketsCount > 0)
                                    <span class="rounded-full bg-brand-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">{{ $openTicketsCount }}</span>
                                @endif
                            </a>
                        @endif
                        @if ($authUser?->hasPermission('network.view'))
                            <a href="{{ route('network.index') }}" class="sidebar-sub-item block rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ request()->routeIs('network.index') ? 'is-active' : '' }}">Monitoring Perangkat</a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Laporan, Pengguna, Pengaturan --}}
            @if ($authUser?->hasPermission('reports.view') || $authUser?->hasPermission('users.manage') || $authUser?->hasPermission('settings.manage'))
                <div class="pt-2 border-t border-slate-100 space-y-1">
                    @if ($authUser?->hasPermission('reports.view'))
                        <x-layout.nav-item
                            :href="route('reports.index')"
                            icon="bar-chart-3"
                            label="Laporan"
                            :active="request()->routeIs('reports.*')"
                        />
                    @endif
                    @if ($authUser?->hasPermission('users.manage'))
                        <x-layout.nav-item
                            :href="route('users.index')"
                            icon="shield-check"
                            label="Pengguna & Role"
                            :active="request()->routeIs('users.*')"
                        />
                    @endif
                    @if ($authUser?->hasPermission('settings.manage'))
                        <x-layout.nav-item
                            :href="route('settings.index')"
                            icon="settings"
                            label="Pengaturan"
                            :active="request()->routeIs('settings.*')"
                        />
                    @endif
                </div>
            @endif
        @endif
    </nav>

    {{-- Footer Sidebar --}}
    <div class="shrink-0 border-t border-slate-200 p-3">
        <div
            :class="sidebarCollapsed ? 'lg:justify-center' : ''"
            class="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5 border border-slate-200/80"
        >
            <span class="h-2 w-2 rounded-full bg-emerald-500 shrink-0"></span>
            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0 flex-1">
                <p class="text-xs font-semibold text-slate-800 truncate">Mode {{ $activeRoleLabel }}</p>
                <p class="text-[11px] text-slate-500 truncate">MySQL 8 Terhubung</p>
            </div>
        </div>
    </div>
</aside>
