@php
    $user = auth()->user();
    $isAdmin = $user && $user->hasAnyRole(['super_admin', 'owner', 'staff']);
    $dashboardUrl = $user ? ($isAdmin ? url('/admin') : route('dashboard')) : null;
    $shortName = $user ? \Illuminate\Support\Str::words($user->name, 1, '') : '';

    // Menu utama customer (berisi halaman yang enak dijelajahi)
    $menu = [
        ['label' => 'Katalog', 'icon' => 'home', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Lokasi', 'icon' => 'map', 'url' => route('locations'), 'active' => request()->routeIs('locations')],
        ['label' => 'Fasilitas', 'icon' => 'sparkles', 'url' => route('facilities'), 'active' => request()->routeIs('facilities')],
        ['label' => 'Favorit', 'icon' => 'heart', 'url' => route('favorites'), 'active' => request()->routeIs('favorites')],
    ];

    if (request()->routeIs('rooms.show')) {
        $menu[] = ['label' => 'Detail Kamar', 'icon' => 'bed', 'url' => url()->current(), 'active' => true];
    }

    if ($user) {
        $menu[] = ['label' => 'Dashboard', 'icon' => 'grid', 'url' => $dashboardUrl, 'active' => request()->routeIs('dashboard')];
    }

    $activeIndex = -1;
    foreach ($menu as $i => $item) {
        if ($item['active']) {
            $activeIndex = $i;
        }
    }

    // Kategori Dropdown Profil
    $dropdownGroups = [
        [
            'title' => 'Akun',
            'items' => [
                ['label' => 'Profil Saya', 'icon' => 'user', 'url' => route('customer.profile.edit'), 'active' => request()->routeIs('customer.profile.edit')],
            ],
        ],
        [
            'title' => 'Keuangan & Layanan',
            'items' => [
                ['label' => 'Transaksi', 'icon' => 'receipt', 'url' => route('tenant.invoices'), 'active' => request()->routeIs('tenant.invoices')],
                ['label' => 'Laporan', 'icon' => 'wrench', 'url' => route('tenant.tickets'), 'active' => request()->routeIs('tenant.tickets')],
            ],
        ],
        [
            'title' => 'Panduan & Bantuan',
            'items' => [
                ['label' => 'Cara Sewa', 'icon' => 'compass', 'url' => route('guide'), 'active' => request()->routeIs('guide')],
                ['label' => 'Bantuan', 'icon' => 'help', 'url' => route('help'), 'active' => request()->routeIs('help')],
            ],
        ],
    ];

    $icons = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z"/><path d="M9 21v-7h6v7"/>',
        'map' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'sparkles' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="M19 3v4M21 5h-4"/>',
        'heart' => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .8-4.5 2-1.5-1.2-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7 7-7Z"/>',
        'bed' => '<path d="M3 19V5M3 10h15a3 3 0 0 1 3 3v6M3 15h18M7 10v5"/>',
        'grid' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'register' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
@endphp

<style>
    /* Tombol Profile Pill & Dropdown Liquid Glass (Desktop) */
    .kf-profile-wrap { position: relative; }
    .kf-profile-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.25rem 0.65rem 0.25rem 0.25rem;
        border-radius: 9999px;
        border: 1px solid rgba(255, 255, 255, 0.35);
        background: rgba(255, 255, 255, 0.25);
        color: inherit;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.15s ease;
    }
    .dark .kf-profile-btn {
        border-color: rgba(255, 255, 255, 0.14);
        background: rgba(255, 255, 255, 0.06);
        color: #f4f4f5;
    }
    .kf-profile-btn:hover { background: rgba(255, 255, 255, 0.42); }
    .dark .kf-profile-btn:hover { background: rgba(255, 255, 255, 0.12); }
    .kf-profile-btn:active { transform: scale(0.96); }
    .kf-avatar {
        width: 1.9rem;
        height: 1.9rem;
        border-radius: 9999px;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        font-weight: 800;
        background: linear-gradient(135deg, #14b8a6, #0f766e);
        color: #ffffff;
        flex-shrink: 0;
    }
    .kf-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .kf-chev { width: 0.9rem; height: 0.9rem; opacity: 0.75; transition: transform 0.2s ease; }
    .kf-chev.is-open { transform: rotate(180deg); }

    .kf-profile-dropdown {
        position: absolute;
        right: 0;
        top: calc(100% + 0.65rem);
        width: 16.5rem;
        padding: 0.55rem;
        border-radius: 1.15rem;
        border: 1px solid rgba(255, 255, 255, 0.5);
        background: rgba(255, 255, 255, 0.84);
        backdrop-filter: blur(22px) saturate(180%);
        -webkit-backdrop-filter: blur(22px) saturate(180%);
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.6);
        z-index: 60;
    }
    .dark .kf-profile-dropdown {
        border-color: rgba(255, 255, 255, 0.13);
        background: rgba(13, 16, 23, 0.86);
        box-shadow: 0 22px 48px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.08);
    }
    .kf-dd-head {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.55rem 0.65rem 0.65rem;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        margin-bottom: 0.4rem;
    }
    .dark .kf-dd-head { border-bottom-color: rgba(255, 255, 255, 0.09); }
    .kf-dd-name { font-size: 0.82rem; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .dark .kf-dd-name { color: #f8fafc; }
    .kf-dd-email { font-size: 0.7rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 11rem; }
    .dark .kf-dd-email { color: #94a3b8; }
    .kf-dd-cat {
        padding: 0.35rem 0.65rem 0.2rem;
        font-size: 0.62rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #94a3b8;
    }
    .kf-dd-link {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        width: 100%;
        padding: 0.52rem 0.65rem;
        border-radius: 0.7rem;
        font-size: 0.82rem;
        font-weight: 500;
        color: #27272a;
        text-decoration: none;
        background: transparent;
        border: none;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.16s ease, color 0.16s ease;
    }
    .dark .kf-dd-link { color: #e4e4e7; }
    .kf-dd-link svg { width: 1rem; height: 1rem; opacity: 0.8; flex-shrink: 0; }
    .kf-dd-link:hover { background: rgba(15, 23, 42, 0.06); }
    .dark .kf-dd-link:hover { background: rgba(255, 255, 255, 0.08); }
    .kf-dd-link.is-active { background: rgba(13, 148, 136, 0.14); color: #0d9488; font-weight: 600; }
    .dark .kf-dd-link.is-active { background: rgba(20, 184, 166, 0.2); color: #2dd4bf; }
    .kf-dd-sep { height: 1px; margin: 0.35rem 0.4rem; background: rgba(15, 23, 42, 0.08); }
    .dark .kf-dd-sep { background: rgba(255, 255, 255, 0.09); }
    .kf-dd-danger { color: #e11d48; }
    .dark .kf-dd-danger { color: #fb7185; }

    /* Mobile default hidden */
    .kf-mobile-actions,
    .kf-mobile-drawer { display: none; }

    @media (max-width: 767px) {
        .kf-nav { padding-left: 0.75rem; padding-right: 0.75rem; }
        .kf-bar {
            width: 100%;
            max-width: 100%;
            justify-content: space-between;
            padding: 0.5rem 0.65rem 0.5rem 0.9rem;
            gap: 0.5rem;
        }
        .kf-brand span { display: inline !important; }
        .kf-menu, .kf-divider, .kf-desktop-only { display: none !important; }
        .kf-mobile-actions { display: inline-flex; align-items: center; gap: 0.35rem; }
        .kf-icon-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 2.35rem; height: 2.35rem; border-radius: 9999px;
            border: 1px solid rgba(15, 23, 42, 0.12);
            background: rgba(255, 255, 255, 0.55); color: #18181b;
            transition: transform 0.15s ease, background-color 0.2s ease;
        }
        .dark .kf-icon-btn { border-color: rgba(255, 255, 255, 0.14); background: rgba(255, 255, 255, 0.06); color: #f4f4f5; }
        .kf-icon-btn:active { transform: scale(0.93); }
        .kf-icon-btn svg { width: 1.15rem; height: 1.15rem; }

        .kf-mobile-drawer {
            display: block;
            margin: 0.5rem auto 0;
            width: 100%;
            max-height: 78vh;
            overflow-y: auto;
            padding: 0.6rem;
            border-radius: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.45);
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(22px) saturate(180%);
            -webkit-backdrop-filter: blur(22px) saturate(180%);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
        }
        .dark .kf-mobile-drawer {
            border-color: rgba(255, 255, 255, 0.12);
            background: rgba(13, 16, 23, 0.88);
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.5);
        }
        .kf-mobile-list { display: flex; flex-direction: column; gap: 0.15rem; }
        .kf-mobile-link {
            display: flex; align-items: center; gap: 0.7rem; width: 100%;
            padding: 0.65rem 0.85rem; border-radius: 0.8rem;
            font-size: 0.88rem; font-weight: 600; color: #27272a;
            text-decoration: none; background: transparent; border: none; text-align: left;
        }
        .dark .kf-mobile-link { color: #e4e4e7; }
        .kf-mobile-link svg { width: 1.1rem; height: 1.1rem; opacity: 0.82; flex-shrink: 0; }
        .kf-mobile-link.is-active { background: rgba(13, 148, 136, 0.14); color: #0d9488; }
        .dark .kf-mobile-link.is-active { background: rgba(20, 184, 166, 0.2); color: #2dd4bf; }
    }

    @media (prefers-reduced-motion: reduce) {
        .kf-profile-btn, .kf-chev, .kf-dd-link, .kf-icon-btn { transition: none !important; }
    }
</style>

<header
    class="kf-nav"
    x-data="kfNav({{ $activeIndex }})"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @keydown.escape.window="mobileOpen = false; profileOpen = false"
    @click.outside="mobileOpen = false; profileOpen = false"
>
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <filter id="kf-lens" x="0" y="0" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
            <feImage x="0" y="0" result="map" preserveAspectRatio="none" />
            <feDisplacementMap in="SourceGraphic" in2="map" scale="56" xChannelSelector="R" yChannelSelector="G" />
        </filter>
    </svg>

    <div
        class="kf-bar"
        x-ref="bar"
        :class="{ 'is-scrolled': scrolled }"
        @pointermove="$el.style.setProperty('--kf-x', ($event.clientX - $el.getBoundingClientRect().left) + 'px')"
    >
        <a href="{{ route('home') }}" class="kf-brand" aria-label="Beranda KostFlow">
            <img src="{{ asset('images/kostflow-logo.png') }}?v=2" alt="">
            <span>KostFlow</span>
        </a>

        <nav class="kf-menu" x-ref="menu" aria-label="Menu utama" @mouseleave="place(active)" @focusout="place(active)">
            <span class="kf-indicator" aria-hidden="true" x-cloak :style="pill"></span>
            @foreach ($menu as $i => $item)
                <a
                    href="{{ $item['url'] }}"
                    data-i="{{ $i }}"
                    class="kf-item {{ $item['active'] ? 'is-active' : '' }}"
                    @mouseenter="place({{ $i }})"
                    @focus="place({{ $i }})"
                    @if ($item['active']) aria-current="page" @endif
                >{!! $svg($item['icon']) !!}<span>{{ $item['label'] }}</span></a>
            @endforeach
        </nav>

        <span class="kf-divider" aria-hidden="true"></span>

        <button type="button" class="kf-item kf-theme kf-desktop-only" @click="toggleTheme($event)" aria-label="Ganti tema">
            <span class="kf-swap" x-show="!isDark">{!! $svg('moon') !!}<span>Gelap</span></span>
            <span class="kf-swap" x-show="isDark" x-cloak>{!! $svg('sun') !!}<span>Terang</span></span>
        </button>

        @auth
            {{-- Profile Pill + Liquid Glass Dropdown (Desktop) --}}
            <div class="kf-profile-wrap kf-desktop-only">
                <button
                    type="button"
                    class="kf-profile-btn"
                    @click="profileOpen = !profileOpen"
                    :aria-expanded="profileOpen.toString()"
                    aria-label="Buka menu profil"
                >
                    <span class="kf-avatar">
                        @if ($user->avatar_path)
                            <img src="{{ route('profile.avatar', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}">
                        @else
                            {{ $user->initials() }}
                        @endif
                    </span>
                    <span>{{ $shortName }}</span>
                    <span class="kf-chev" :class="{ 'is-open': profileOpen }">{!! $svg('chevron') !!}</span>
                </button>

                <div
                    class="kf-profile-dropdown"
                    x-show="profileOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-180"
                    x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-140"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                >
                    <div class="kf-dd-head">
                        <span class="kf-avatar" style="width:2.3rem;height:2.3rem;">
                            @if ($user->avatar_path)
                                <img src="{{ route('profile.avatar', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}">
                            @else
                                {{ $user->initials() }}
                            @endif
                        </span>
                        <div style="min-width:0;">
                            <div class="kf-dd-name">{{ $user->name }}</div>
                            <div class="kf-dd-email">{{ $user->email }}</div>
                        </div>
                    </div>

                    @foreach ($dropdownGroups as $group)
                        <div class="kf-dd-cat">{{ $group['title'] }}</div>
                        @foreach ($group['items'] as $dItem)
                            <a
                                href="{{ $dItem['url'] }}"
                                class="kf-dd-link {{ $dItem['active'] ? 'is-active' : '' }}"
                                @click="profileOpen = false"
                            >
                                {!! $svg($dItem['icon']) !!}
                                <span>{{ $dItem['label'] }}</span>
                            </a>
                        @endforeach
                        <div class="kf-dd-sep"></div>
                    @endforeach

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="kf-dd-link kf-dd-danger">
                            {!! $svg('logout') !!}
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        @else
            <a href="{{ route('login') }}" class="kf-item kf-desktop-only">{!! $svg('login') !!}<span>Masuk</span></a>
            <a href="{{ route('register') }}" class="kf-item kf-register kf-desktop-only">{!! $svg('register') !!}<span>Daftar</span></a>
        @endauth

        {{-- Kontrol Mobile --}}
        <div class="kf-mobile-actions">
            <button type="button" class="kf-icon-btn" @click="toggleTheme($event)" aria-label="Ganti tema">
                <span x-show="!isDark">{!! $svg('moon') !!}</span>
                <span x-show="isDark" x-cloak>{!! $svg('sun') !!}</span>
            </button>
            <button
                type="button"
                class="kf-icon-btn"
                @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen.toString()"
                aria-label="Buka menu navigasi"
            >
                <span x-show="!mobileOpen">{!! $svg('menu') !!}</span>
                <span x-show="mobileOpen" x-cloak>{!! $svg('close') !!}</span>
            </button>
        </div>
    </div>

    {{-- Drawer Mobile --}}
    <div
        class="kf-mobile-drawer"
        x-show="mobileOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
    >
        <nav class="kf-mobile-list" aria-label="Menu navigasi mobile">
            @auth
                <div class="kf-dd-head" style="margin-bottom:0.25rem;">
                    <span class="kf-avatar" style="width:2.3rem;height:2.3rem;">
                        @if ($user->avatar_path)
                            <img src="{{ route('profile.avatar', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}">
                        @else
                            {{ $user->initials() }}
                        @endif
                    </span>
                    <div style="min-width:0;">
                        <div class="kf-dd-name">{{ $user->name }}</div>
                        <div class="kf-dd-email">{{ $user->email }}</div>
                    </div>
                </div>
            @endauth

            <div class="kf-dd-cat">Jelajah</div>
            @foreach ($menu as $item)
                <a href="{{ $item['url'] }}" @click="mobileOpen = false" class="kf-mobile-link {{ $item['active'] ? 'is-active' : '' }}">
                    {!! $svg($item['icon']) !!}
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <div class="kf-dd-sep"></div>

            @auth
                @foreach ($dropdownGroups as $group)
                    <div class="kf-dd-cat">{{ $group['title'] }}</div>
                    @foreach ($group['items'] as $dItem)
                        <a href="{{ $dItem['url'] }}" @click="mobileOpen = false" class="kf-mobile-link {{ $dItem['active'] ? 'is-active' : '' }}">
                            {!! $svg($dItem['icon']) !!}
                            <span>{{ $dItem['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
                <div class="kf-dd-sep"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kf-mobile-link kf-dd-danger">
                        {!! $svg('logout') !!}
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="kf-mobile-link">{!! $svg('login') !!}<span>Masuk</span></a>
                <a href="{{ route('register') }}" class="kf-mobile-link is-active">{!! $svg('register') !!}<span>Daftar Akun</span></a>
            @endauth
        </nav>
    </div>
</header>

<script>
    function kfNav(active) {
        return {
            active,
            current: active,
            scrolled: window.scrollY > 24,
            mobileOpen: false,
            profileOpen: false,
            pill: 'opacity: 0',

            init() {
                this.$nextTick(() => {
                    new ResizeObserver(() => {
                        this.place(this.current);
                        this.lens();
                    }).observe(this.$refs.bar, { box: 'border-box' });
                });
            },

            place(i) {
                this.current = i;
                const el = this.$refs.menu.querySelector(`[data-i="${i}"]`);
                this.pill = el
                    ? `opacity: 1; width: ${el.offsetWidth}px; transform: translateX(${el.offsetLeft}px)`
                    : 'opacity: 0';
            },

            lens() {
                if (!/Chrome\//.test(navigator.userAgent)) return;

                const bar = this.$refs.bar;
                const w = bar.offsetWidth, h = bar.offsetHeight;
                if (!w || !h) return;

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                const map = ctx.createImageData(w, h);
                const r = Math.min(h / 2, w / 2), band = 24;

                for (let y = 0; y < h; y++) {
                    for (let x = 0; x < w; x++) {
                        const px = x + 0.5 - w / 2, py = y + 0.5 - h / 2;
                        const qx = Math.abs(px) - (w / 2 - r), qy = Math.abs(py) - (h / 2 - r);
                        let d, nx = 0, ny = 0;

                        if (qx > 0 && qy > 0) {
                            const len = Math.hypot(qx, qy);
                            d = r - len;
                            nx = (qx / len) * Math.sign(px);
                            ny = (qy / len) * Math.sign(py);
                        } else if (qx > qy) {
                            d = r - qx;
                            nx = Math.sign(px);
                        } else {
                            d = r - qy;
                            ny = Math.sign(py);
                        }

                        const m = d < band ? (1 - Math.max(d, 0) / band) ** 2 : 0;
                        const i = (y * w + x) * 4;
                        map.data[i] = 128 - nx * m * 127;
                        map.data[i + 1] = 128 - ny * m * 127;
                        map.data[i + 2] = 128;
                        map.data[i + 3] = 255;
                    }
                }
                ctx.putImageData(map, 0, 0);

                const filter = this.$root.querySelector('#kf-lens');
                const image = filter.querySelector('feImage');
                for (const node of [filter, image]) {
                    node.setAttribute('width', w);
                    node.setAttribute('height', h);
                }
                image.setAttribute('href', canvas.toDataURL());
                bar.style.backdropFilter = 'url(#kf-lens) blur(var(--kf-blur)) saturate(180%)';
            },
        };
    }
</script>