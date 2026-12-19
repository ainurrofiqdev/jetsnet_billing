@extends('layouts.app')

@section('title', 'Akses Ditolak')

@section('content')
    <div class="mx-auto max-w-lg py-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-card space-y-4">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                <x-lucide-shield-alert class="w-7 h-7" />
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-red-600">HTTP 403 &bull; Akses Dibatasi</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Anda Tidak Memiliki Hak Akses</h1>
                <p class="mt-2 text-sm text-slate-600">
                    {{ (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'Halaman ini hanya tersedia untuk role pengguna yang memiliki otorisasi khusus.' }}
                </p>
            </div>

            @php
                $user = auth()->user();
                $homeUrl = ($user && $user->hasRole('pelanggan') && $user->roles()->count() === 1)
                    ? route('portal.index')
                    : route('dashboard.index');
            @endphp

            <div class="flex items-center justify-center gap-3 pt-2">
                <x-ui.button variant="primary" :href="$homeUrl" icon="arrow-left">
                    Kembali ke Beranda
                </x-ui.button>
            </div>
        </div>
    </div>
@endsection
