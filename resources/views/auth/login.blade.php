<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — PT Jember Teknologi Solusi (JetsNet)</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .login-outer-bg {
            background: radial-gradient(circle at 18% 20%, #3b8ef2 0%, #1964c4 45%, #0c3d82 100%);
        }
        .sphere-main {
            background: radial-gradient(circle at 30% 28%, #479bf7 0%, #1c6bd0 52%, #093b80 100%);
            box-shadow: 24px 20px 60px rgba(9, 43, 98, 0.35);
        }
        .sphere-accent {
            background: radial-gradient(circle at 32% 28%, #4fa2fa 0%, #1f6fd4 56%, #0b418c 100%);
            box-shadow: 10px 16px 35px rgba(8, 38, 88, 0.38);
        }
    </style>
</head>
<body class="login-outer-bg min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-10 antialiased">
    <div
        x-data="{
            login: @js(old('login', '')),
            password: '',
            showPassword: false,
            forgotOpen: false,
            demoOpen: false,
            fillDemo(account) {
                this.login = account;
                this.password = 'password';
                this.demoOpen = false;
            }
        }"
        class="relative w-full max-w-[920px] rounded-[28px] bg-white shadow-[0_28px_75px_rgba(4,24,66,0.44)] overflow-hidden"
    >
        <div class="grid grid-cols-1 lg:grid-cols-12 min-h-[540px]">
            {{-- Panel Kiri: WELCOME, PT JEMBER TEKNOLOGI SOLUSI, dan Logo PT --}}
            <div class="lg:col-span-6 relative overflow-hidden bg-gradient-to-br from-[#2d84e8] via-[#1761bf] to-[#0b3d84] lg:bg-none lg:bg-white p-8 sm:p-10 lg:p-11 flex flex-col justify-center">
                {{-- Dekorasi Bola 3D Biru (Desktop sesuai referensi) --}}
                <div class="hidden lg:block pointer-events-none absolute -top-28 -left-24 h-[520px] w-[520px] rounded-full sphere-main"></div>
                <div class="hidden lg:block pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full sphere-accent"></div>
                <div class="hidden lg:block pointer-events-none absolute bottom-10 right-6 h-44 w-44 rounded-full sphere-accent"></div>

                {{-- Dekorasi Mobile --}}
                <div class="lg:hidden pointer-events-none absolute -bottom-16 -right-12 h-48 w-48 rounded-full bg-white/10"></div>

                {{-- Konten Branding --}}
                <div class="relative z-10 text-white max-w-xs">
                    <div class="mb-5">
                        <img
                            src="{{ asset('images/jetsnet-logo-white.png') }}"
                            alt="Logo JetsNet — PT Jember Teknologi Solusi"
                            class="h-12 sm:h-14 w-auto object-contain drop-shadow-[0_6px_18px_rgba(4,24,66,0.35)]"
                        >
                    </div>

                    <h1 class="text-3xl sm:text-[36px] font-extrabold tracking-wide uppercase leading-none drop-shadow-xs">
                        WELCOME
                    </h1>
                    <p class="mt-2 text-xs sm:text-sm font-bold tracking-[0.09em] text-blue-100 uppercase">
                        PT JEMBER TEKNOLOGI SOLUSI
                    </p>

                    <p class="mt-4 text-xs leading-relaxed text-blue-100/90">
                        Sistem Informasi Manajemen Operasional, Billing Pelanggan Prabayar &amp; Monitoring Router MikroTik.
                    </p>
                </div>
            </div>

            {{-- Panel Kanan: Form Sign In --}}
            <div class="lg:col-span-6 relative bg-white p-7 sm:p-10 lg:p-12 flex flex-col justify-center">
                {{-- Aksen Bola Sudut Kanan Bawah --}}
                <div class="hidden sm:block pointer-events-none absolute -bottom-14 -right-12 h-36 w-36 rounded-full sphere-accent opacity-95"></div>

                <div class="relative z-10 max-w-sm w-full mx-auto">
                    <div>
                        <h2 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900">Sign in</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Masuk menggunakan username atau email akun Anda.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">
                            <x-lucide-check-circle-2 class="w-4 h-4 shrink-0 text-emerald-600 mt-0.5" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                            <x-lucide-alert-circle class="w-4 h-4 shrink-0 text-red-600 mt-0.5" />
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                        @csrf

                        {{-- Username / Email --}}
                        <div>
                            <label for="login" class="sr-only">Username atau Email</label>
                            <div class="flex items-center gap-3 rounded-xl bg-slate-100 px-3.5 py-2.5 border border-transparent focus-within:bg-white focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/20 transition">
                                <x-lucide-user class="w-4 h-4 text-slate-500 shrink-0" />
                                <input
                                    id="login"
                                    type="text"
                                    name="login"
                                    x-model="login"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Username atau Email"
                                    class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
                                >
                            </div>
                        </div>

                        {{-- Password + Eye Icon --}}
                        <div>
                            <label for="password" class="sr-only">Kata Sandi</label>
                            <div class="flex items-center gap-3 rounded-xl bg-slate-100 px-3.5 py-2.5 border border-transparent focus-within:bg-white focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/20 transition">
                                <x-lucide-lock class="w-4 h-4 text-slate-500 shrink-0" />
                                <input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    x-model="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Password"
                                    class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    class="inline-flex items-center justify-center rounded-lg p-1 text-slate-500 hover:text-[#0e4285] transition-colors cursor-pointer shrink-0"
                                >
                                    <span x-show="!showPassword">
                                        <x-lucide-eye class="w-4 h-4" />
                                    </span>
                                    <span x-show="showPassword" x-cloak>
                                        <x-lucide-eye-off class="w-4 h-4" />
                                    </span>
                                </button>
                            </div>
                        </div>

                        {{-- Lupa Password --}}
                        <div class="flex items-center justify-end text-xs pt-0.5">
                            <button
                                type="button"
                                @click="forgotOpen = true"
                                class="font-semibold text-[#0e4285] hover:text-brand-600 hover:underline cursor-pointer"
                            >
                                Lupa Password?
                            </button>
                        </div>

                        {{-- Submit Button --}}
                        <button
                            type="submit"
                            class="w-full rounded-xl bg-[#0e4285] hover:bg-[#093268] active:bg-[#072650] px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors cursor-pointer"
                        >
                            Sign in
                        </button>
                    </form>

                    {{-- Divider + Aksi Tambahan --}}
                    <div class="my-5 flex items-center gap-3">
                        <span class="h-px flex-1 bg-slate-200"></span>
                        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">atau</span>
                        <span class="h-px flex-1 bg-slate-200"></span>
                    </div>

                    @if (app()->environment('local'))
                        <button
                            type="button"
                            @click="demoOpen = true"
                            class="w-full rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 transition-colors cursor-pointer"
                        >
                            Pilih Akun Uji Coba (6 Role)
                        </button>
                    @else
                        <button
                            type="button"
                            @click="forgotOpen = true"
                            class="w-full rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 transition-colors cursor-pointer"
                        >
                            Bantuan Akses &amp; Aktivasi Pelanggan
                        </button>
                    @endif

                    <p class="mt-6 text-center text-[11px] text-slate-500">
                        Kendala akun? Hubungi
                        <button type="button" @click="forgotOpen = true" class="font-semibold text-[#0e4285] hover:underline cursor-pointer">
                            Admin PT Jember Teknologi Solusi
                        </button>
                    </p>
                </div>
            </div>
        </div>

        {{-- Modal Lupa Password / Bantuan --}}
        <div
            x-show="forgotOpen"
            x-cloak
            @keydown.escape.window="forgotOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4"
        >
            <div @click.outside="forgotOpen = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-lucide-shield-question class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Bantuan Akses &amp; Reset Password</h3>
                            <p class="text-xs text-slate-500">PT Jember Teknologi Solusi — JetsNet</p>
                        </div>
                    </div>
                    <button type="button" @click="forgotOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                        <x-lucide-x class="w-4 h-4" />
                    </button>
                </div>
                <p class="text-xs leading-relaxed text-slate-600">
                    Untuk keamanan akun internal maupun portal pelanggan, reset kata sandi dilakukan langsung oleh <strong>Admin</strong> melalui menu <strong>Pengguna &amp; Role</strong>. Hubungi kantor pusat atau WhatsApp NOC agar password Anda diatur ulang.
                </p>
                <div class="flex justify-end">
                    <button type="button" @click="forgotOpen = false" class="rounded-xl bg-[#0e4285] px-4 py-2 text-xs font-semibold text-white hover:bg-[#093268] cursor-pointer">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Akun Uji Coba (Khusus Environment Local) --}}
        @if (app()->environment('local'))
            <div
                x-show="demoOpen"
                x-cloak
                @keydown.escape.window="demoOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4"
            >
                <div @click.outside="demoOpen = false" class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 p-6 shadow-xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Akun Uji Coba Berdasarkan Role</h3>
                            <p class="text-xs text-slate-500">Klik salah satu role untuk mengisi form login (password: <code class="font-mono text-slate-700">password</code>).</p>
                        </div>
                        <button type="button" @click="demoOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 cursor-pointer">
                            <x-lucide-x class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ([
                            ['role' => 'Admin', 'name' => 'Administrator Utama', 'user' => 'admin', 'desc' => 'Akses penuh, verifikasi, MikroTik'],
                            ['role' => 'Customer Service', 'name' => 'Customer Service', 'user' => 'cs.jetsnet', 'desc' => 'Pelanggan, invoice, tiket'],
                            ['role' => 'NOC', 'name' => 'Petugas NOC', 'user' => 'noc.jetsnet', 'desc' => 'Mikrotik, monitoring, tiket'],
                            ['role' => 'Teknisi', 'name' => 'Teknisi Lapangan', 'user' => 'teknisi.jetsnet', 'desc' => 'Tiket lapangan & lokasi'],
                            ['role' => 'Collector', 'name' => 'Collector Penagihan', 'user' => 'collector.jetsnet', 'desc' => 'Penagihan & pengeluaran'],
                            ['role' => 'Pelanggan', 'name' => 'Akun Uji Pelanggan', 'user' => 'pelanggan.demo', 'desc' => 'Portal tagihan & lapor gangguan'],
                        ] as $acc)
                            <button
                                type="button"
                                @click="fillDemo(@js($acc['user']))"
                                class="text-left rounded-xl border border-slate-200 p-3 hover:border-brand-500 hover:bg-brand-50/40 transition-colors cursor-pointer"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-navy-900">{{ $acc['role'] }}</span>
                                    <span class="text-[11px] font-mono text-slate-500">{{ $acc['user'] }}</span>
                                </div>
                                <p class="mt-0.5 text-xs font-medium text-slate-700">{{ $acc['name'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ $acc['desc'] }}</p>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</body>
</html>
