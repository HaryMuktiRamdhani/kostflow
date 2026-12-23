@php
    $user = auth()->user();
    $dashboardUrl = $user
        ? ($user->hasAnyRole(['super_admin', 'owner', 'staff']) ? url('/admin') : route('dashboard'))
        : null;

    $menu = [['label' => 'Katalog', 'url' => route('home'), 'active' => request()->routeIs('home')]];

    if (request()->routeIs('rooms.show')) {
        $menu[] = ['label' => 'Detail Kamar', 'url' => url()->current(), 'active' => true];
    }

    if ($user) {
        $menu[] = ['label' => 'Dashboard', 'url' => $dashboardUrl, 'active' => request()->routeIs('dashboard')];
    }

    $activeIndex = -1;
    foreach ($menu as $i => $item) {
        if ($item['active']) {
            $activeIndex = $i;
        }
    }
@endphp

<header
    class="kf-nav"
    x-data="{ open: false, scrolled: false, hover: null, active: {{ $activeIndex }} }"
    x-init="scrolled = window.scrollY > 24"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @resize.window="if (window.innerWidth >= 768) open = false"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
>
    <div
        class="kf-glass kf-bar"
        :class="{ 'is-scrolled': scrolled }"
        @pointermove="$el.style.setProperty('--kf-x', ($event.clientX - $el.getBoundingClientRect().left) + 'px')"
    >
        <a href="{{ route('home') }}" class="kf-press flex items-center gap-2.5 justify-self-start rounded-full">
            <img src="{{ asset('images/kostflow-logo.png') }}?v=2" alt="KostFlow" class="h-8 w-8 object-contain">
            <span class="text-base font-extrabold tracking-tight">KostFlow</span>
        </a>

        <nav class="kf-menu hidden md:grid" aria-label="Menu utama" @mouseleave="hover = null" @focusout="hover = null">
            <span
                aria-hidden="true"
                class="kf-indicator"
                style="--kf-i: {{ max($activeIndex, 0) }}; opacity: {{ $activeIndex < 0 ? 0 : 1 }}"
                :style="{ '--kf-i': Math.max(hover ?? active, 0), opacity: (hover ?? active) < 0 ? 0 : 1 }"
            ></span>
            @foreach ($menu as $i => $item)
                <a
                    href="{{ $item['url'] }}"
                    class="kf-link kf-press {{ $item['active'] ? 'is-active' : '' }}"
                    @mouseenter="hover = {{ $i }}"
                    @focus="hover = {{ $i }}"
                    @if ($item['active']) aria-current="page" @endif
                >{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="col-start-3 flex items-center gap-1.5 justify-self-end">
            <button type="button" @click="toggleTheme($event)" aria-label="Ganti tema" class="kf-icon kf-press">
                <span x-show="!isDark">🌙</span>
                <span x-show="isDark" x-cloak>☀️</span>
            </button>

            <div class="hidden items-center gap-1.5 md:flex">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="kf-btn kf-press">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="kf-btn kf-press">Masuk</a>
                    <a href="{{ route('register') }}" class="kf-btn kf-btn-primary kf-press">Daftar</a>
                @endauth
            </div>

            <button
                type="button"
                class="kf-icon kf-press kf-burger md:hidden"
                :class="{ 'is-open': open }"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="kf-mobile-menu"
                :aria-label="open ? 'Tutup menu' : 'Buka menu'"
            >
                <span></span><span></span>
            </button>
        </div>
    </div>

    <div
        id="kf-mobile-menu"
        class="kf-glass kf-sheet md:hidden"
        x-show="open"
        x-cloak
        x-transition:enter="kf-sheet-motion"
        x-transition:enter-start="kf-sheet-hidden"
        x-transition:enter-end="kf-sheet-shown"
        x-transition:leave="kf-sheet-motion"
        x-transition:leave-start="kf-sheet-shown"
        x-transition:leave-end="kf-sheet-hidden"
    >
        <nav class="grid gap-1" aria-label="Menu seluler">
            @foreach ($menu as $item)
                <a
                    href="{{ $item['url'] }}"
                    class="kf-sheet-link kf-press {{ $item['active'] ? 'is-active' : '' }}"
                    @click="open = false"
                    @if ($item['active']) aria-current="page" @endif
                >{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="mt-2 border-t border-zinc-500/15 pt-2">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kf-btn kf-press w-full">Keluar</button>
                </form>
            @else
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" class="kf-btn kf-press">Masuk</a>
                    <a href="{{ route('register') }}" class="kf-btn kf-btn-primary kf-press">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
</header>