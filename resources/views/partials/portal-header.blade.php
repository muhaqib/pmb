<div class="flex min-w-0 items-center gap-2 sm:gap-3">
    <button type="button" id="sidebar-toggle" class="md:hidden inline-flex items-center justify-center rounded-lg min-h-11 min-w-11" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
        <span class="material-symbols-outlined" aria-hidden="true">menu</span>
    </button>
    <a href="{{ route($home) }}" class="flex items-center gap-2 font-semibold whitespace-nowrap">
        <span class="material-symbols-outlined" aria-hidden="true">{{ $portalIcon }}</span>
        {{ $portalName }}
    </a>
</div>
<p class="hidden sm:block truncate text-sm">{{ auth()->user()->name }}</p>
