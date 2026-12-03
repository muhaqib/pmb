<button type="button" id="sidebar-overlay" class="fixed inset-0 bg-black/40 z-40 hidden md:hidden" aria-label="Tutup menu" tabindex="-1"></button>
<aside id="sidebar" class="sidebar -translate-x-full md:translate-x-0 transition-transform motion-reduce:transition-none duration-200">
    <nav class="flex-1 overflow-y-auto px-2 space-y-1" aria-label="Navigasi utama">
        @foreach ($navigation as [$route, $pattern, $icon, $label, $fragment])
            @php($active = $pattern && request()->routeIs($pattern))
            <a href="{{ route($route) . $fragment }}" class="sidebar-nav-item {{ $active ? 'sidebar-nav-item-active' : '' }}" @if($active) aria-current="page" @endif>
                <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    <form action="{{ route('logout') }}" method="POST" class="border-t border-outline-variant/40 pt-3 px-2">
        @csrf
        <button type="submit" class="sidebar-nav-item text-error">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span> Keluar
        </button>
    </form>
</aside>
