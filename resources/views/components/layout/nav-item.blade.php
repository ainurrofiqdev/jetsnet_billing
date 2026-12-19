@props([
    'href' => '#',
    'icon' => 'circle',
    'label' => '',
    'active' => false,
    'badge' => null,
])

<a
    href="{{ $href }}"
    title="{{ $label }}"
    :class="sidebarCollapsed ? 'lg:justify-center lg:px-2.5' : ''"
    class="sidebar-nav-item group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors {{ $active ? 'is-active' : '' }}"
>
    @if ($active)
        <span class="absolute left-0 top-1/2 -translate-y-1/2 h-5 w-1 rounded-r-full bg-brand-600 dark:bg-blue-500"></span>
    @endif

    <x-dynamic-component
        :component="'lucide-' . $icon"
        class="sidebar-nav-icon w-[18px] h-[18px] shrink-0 transition-colors"
    />

    <span
        :class="sidebarCollapsed ? 'lg:hidden' : ''"
        class="flex-1 truncate"
    >
        {{ $label }}
    </span>

    @if (!is_null($badge))
        <span
            :class="sidebarCollapsed ? 'lg:hidden' : ''"
            class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $active ? 'bg-brand-600 text-white' : 'bg-blue-50 text-brand-600 dark:bg-blue-500/20 dark:text-blue-400' }}"
        >
            {{ $badge }}
        </span>
    @endif
</a>
