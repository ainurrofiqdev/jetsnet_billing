<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'JetsNet ISP') — PT Jember Teknologi Solusi</title>

    <script>
        (function () {
            const stored = localStorage.getItem('jetsnet_theme');
            const mode = stored === 'dark' ? 'dark' : 'light';
            if (stored !== mode) {
                localStorage.setItem('jetsnet_theme', mode);
            }
            document.documentElement.classList.toggle('dark', mode === 'dark');

            window.applyJetsnetTheme = function (nextMode) {
                const normalized = nextMode === 'dark' ? 'dark' : 'light';
                localStorage.setItem('jetsnet_theme', normalized);
                document.documentElement.classList.toggle('dark', normalized === 'dark');
                window.dispatchEvent(new CustomEvent('jetsnet-theme-changed', {
                    detail: { mode: normalized, dark: normalized === 'dark' }
                }));
            };
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#F8FAFC] text-[#1E293B] antialiased">
    <div id="jetsnet-nav-progress" aria-hidden="true"></div>
    <div
        x-data="{
            sidebarOpen: false,
            sidebarCollapsed: localStorage.getItem('jetsnet_sidebar_collapsed') === 'true'
        }"
        x-init="$watch('sidebarCollapsed', value => localStorage.setItem('jetsnet_sidebar_collapsed', value))"
        class="min-h-screen flex"
    >
        {{-- Sidebar Navigasi --}}
        <x-layout.sidebar />

        {{-- Area Konten Utama --}}
        <div
            :class="sidebarCollapsed ? 'lg:pl-[74px]' : 'lg:pl-64'"
            class="flex flex-1 flex-col min-w-0 transition-all duration-200 ease-out print:pl-0"
        >
            <x-layout.topbar />

            <main id="jetsnet-main" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div id="jetsnet-page-content" class="mx-auto max-w-7xl space-y-5 page-slide-enter">
                    @hasSection('breadcrumb')
                        <div id="jetsnet-breadcrumb" class="no-print md:hidden">
                            @yield('breadcrumb')
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>

            <footer class="no-print border-t border-slate-200 bg-white px-4 py-3.5 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between text-xs text-slate-500">
                    <p>&copy; {{ date('Y') }} <span class="font-semibold text-navy-900">PT Jember Teknologi Solusi</span> &bull; JetsNet ISP.</p>
                    <p>Laravel {{ app()->version() }} &bull; MySQL 8 &bull; Role-Based Access</p>
                </div>
            </footer>
        </div>
    </div>

    {{-- Toast Notification Global --}}
    <x-ui.toast />

    @if (session('success') || session('error'))
        <script>
            document.addEventListener('alpine:init', () => {
                setTimeout(() => {
                    @if (session('success'))
                        window.notify?.('success', 'Berhasil', @js(session('success')));
                    @endif
                    @if (session('error'))
                        window.notify?.('error', 'Terjadi Kesalahan', @js(session('error')));
                    @endif
                }, 100);
            });
        </script>
    @endif

    <div id="jetsnet-page-scripts">
        @stack('scripts')
    </div>
</body>
</html>
