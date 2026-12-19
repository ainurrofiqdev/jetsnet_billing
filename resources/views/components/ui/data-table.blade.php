@props([
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'rounded-xl bg-white border border-slate-200 shadow-card overflow-hidden']) }}>
    @isset($toolbar)
        <div class="border-b border-slate-200 px-4 py-3.5 sm:px-5 bg-white">
            {{ $toolbar }}
        </div>
    @endisset

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            @isset($head)
                <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    {{ $head }}
                </thead>
            @endisset

            <tbody class="divide-y divide-slate-100 bg-white {{ $striped ? '[&>tr:nth-child(even)]:bg-slate-50/50' : '' }}">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-slate-200 bg-slate-50/40 px-4 py-3 sm:px-5">
            {{ $footer }}
        </div>
    @endisset
</div>
