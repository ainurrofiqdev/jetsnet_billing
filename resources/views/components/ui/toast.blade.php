<div
    x-data="{
        items: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.items.push({
                id,
                type: detail.type || 'info',
                title: detail.title || 'Informasi',
                message: detail.message || '',
            });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.items = this.items.filter(item => item.id !== id);
        }
    }"
    @toast.window="add($event.detail)"
    class="fixed top-4 right-4 z-[60] flex flex-col gap-2.5 w-full max-w-sm pointer-events-none px-4 sm:px-0"
    aria-live="polite"
>
    <template x-for="item in items" :key="item.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 sm:translate-x-4"
            x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="pointer-events-auto flex items-start gap-3 rounded-xl bg-white border p-3.5 shadow-dropdown"
            :class="{
                'border-emerald-200': item.type === 'success',
                'border-amber-200': item.type === 'warning',
                'border-red-200': item.type === 'danger',
                'border-blue-200': item.type === 'info',
            }"
        >
            <span x-show="item.type === 'success'" class="mt-0.5 text-emerald-600 shrink-0">
                <x-lucide-check-circle-2 class="w-5 h-5" />
            </span>
            <span x-show="item.type === 'warning'" class="mt-0.5 text-amber-600 shrink-0">
                <x-lucide-alert-triangle class="w-5 h-5" />
            </span>
            <span x-show="item.type === 'danger'" class="mt-0.5 text-red-600 shrink-0">
                <x-lucide-alert-circle class="w-5 h-5" />
            </span>
            <span x-show="item.type === 'info'" class="mt-0.5 text-blue-600 shrink-0">
                <x-lucide-info class="w-5 h-5" />
            </span>

            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-slate-900" x-text="item.title"></p>
                <p x-show="item.message" class="mt-0.5 text-xs text-slate-600" x-text="item.message"></p>
            </div>

            <button
                type="button"
                @click="remove(item.id)"
                aria-label="Tutup notifikasi"
                class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-colors cursor-pointer shrink-0"
            >
                <x-lucide-x class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>
