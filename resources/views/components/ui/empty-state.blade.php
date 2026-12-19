@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia saat ini.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-12 rounded-xl border border-dashed border-slate-300 bg-white']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
        <x-dynamic-component :component="'lucide-' . $icon" class="w-6 h-6" />
    </div>

    <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ $title }}</h3>
    <p class="mt-1 max-w-sm text-xs sm:text-sm text-slate-500">{{ $description }}</p>

    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
            {{ $slot }}
        </div>
    @endif
</div>
