@php
    $user = auth()->user();
    $isAdmin = $user && $user->hasAnyRole(['super_admin', 'owner', 'staff']);
    $dashboardUrl = $user ? ($isAdmin ? url('/admin') : route('dashboard')) : null;

    $menu = [
        ['label' => 'Katalog', 'icon' => 'home', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Cara Sewa', 'icon' => 'compass', 'url' => route('guide'), 'active' => request()->routeIs('guide')],
    ];

    if (request()->routeIs('rooms.show')) {
        $menu[] = ['label' => 'Detail Kamar', 'icon' => 'bed', 'url' => url()->current(), 'active' => true];
    }

    if ($user && ! $isAdmin) {
        $menu[] = ['label' => 'Tagihan', 'icon' => 'receipt', 'url' => route('dashboard').'#tagihan', 'active' => false];
        $menu[] = ['label' => 'Laporan', 'icon' => 'wrench', 'url' => route('dashboard').'#tiket', 'active' => false];
    }

    $menu[] = ['label' => 'Bantuan', 'icon' => 'help', 'url' => route('help'), 'active' => request()->routeIs('help')];

    if ($user) {
        $menu[] = ['label' => 'Dashboard', 'icon' => 'grid', 'url' => $dashboardUrl, 'active' => request()->routeIs('dashboard')];
    }

    $activeIndex = -1;
    foreach ($menu as $i => $item) {
        if ($item['active']) {
            $activeIndex = $i;
        }
    }

    // Ikon garis (gaya Lucide), ditanam langsung tanpa library
    $icons = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z"/><path d="M9 21v-7h6v7"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'bed' => '<path d="M3 19V5M3 10h15a3 3 0 0 1 3 3v6M3 15h18M7 10v5"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'grid' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'register' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
@endphp

<style>
    /* Default desktop: sembunyikan elemen khusus mobile */
    .kf-mobile-actions,
    .kf-mobile-drawer {
        display: none;
    }

    /* Mobile (< 768px): ganti bar padat jadi Logo + Tema + Hamburger */
    @media (max-width: 767px) {
        .kf-nav {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        .kf-bar {
            width: 100%;
            max-width: 100%;
            justify-content: space-between;
            padding: 0.5rem 0.65rem 0.5rem 0.9rem;
            gap: 0.5rem;
        }
        .kf-brand span {
            display: inline !important;
        }
        .kf-menu,
        .kf-divider,
        .kf-desktop-only {
            display: none !important;
        }
        .kf-mobile-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .kf-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 9999px;
            border: 1px solid rgba(15, 23, 42, 0.12);
            background: rgba(255, 255, 255, 0.55);
            color: #18181b;
            transition: transform 0.15s ease, background-color 0.2s ease, border-color 0.2s ease;
        }
        .dark .kf-icon-btn {
            border-color: rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.06);
            color: #f4f4f5;
        }
        .kf-icon-btn:active {
            transform: scale(0.93);
        }
        .kf-icon-btn svg {
            width: 1.15rem;
            height: 1.15rem;
        }

        .kf-mobile-drawer {
            display: block;
            margin: 0.5rem auto 0;
            width: 100%;
            padding: 0.55rem;
            border-radius: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.45);
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(22px) saturate(180%);
            -webkit-backdrop-filter: blur(22px) saturate(180%);
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14);
        }
        .dark .kf-mobile-drawer {
            border-color: rgba(255, 255, 255, 0.12);
            background: rgba(13, 16, 23, 0.86);
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.45);
        }
        .kf-mobile-list {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }
        .kf-mobile-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            width: 100%;
            padding: 0.7rem 0.9rem;
            border-radius: 0.85rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #27272a;
            text-decoration: none;
            background: transparent;
            border: none;
            text-align: left;
            transition: background-color 0.18s ease, color 0.18s ease, transform 0.12s ease;
        }
        .dark .kf-mobile-link {
            color: #e4e4e7;
        }
        .kf-mobile-link svg {
            width: 1.15rem;
            height: 1.15rem;
            opacity: 0.82;
            flex-shrink: 0;
        }
        .kf-mobile-link:active {
            transform: scale(0.985);
        }
        .kf-mobile-link:hover {
            background: rgba(15, 23, 42, 0.06);
        }
        .dark .kf-mobile-link:hover {
            background: rgba(255, 255, 255, 0.08);
        }
        .kf-mobile-link.is-active {
            background: rgba(13, 148, 136, 0.14);
            color: #0d9488;
        }
        .dark .kf-mobile-link.is-active {
            background: rgba(20, 184, 166, 0.2);
            color: #2dd4bf;
        }
        .kf-mobile-sep {
            height: 1px;
            margin: 0.35rem 0.5rem;
            background: rgba(15, 23, 42, 0.08);
        }
        .dark .kf-mobile-sep {
            background: rgba(255, 255, 255, 0.1);
        }
        .kf-mobile-danger {
            color: #e11d48;
        }
        .dark .kf-mobile-danger {
            color: #fb7185;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .kf-icon-btn,
        .kf-mobile-link {
            transition: none !important;
        }
    }
</style>

<header
    class="kf-nav"
    x-data="kfNav({{ $activeIndex }})"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @keydown.escape.window="mobileOpen = false"
    @click.outside="mobileOpen = false"
>
    {{-- Filter pembiasan kaca (dipakai di browser berbasis Chromium) --}}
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

        {{-- Menu Desktop (tidak berubah) --}}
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
            <form method="POST" action="{{ route('logout') }}" class="kf-desktop-only">
                @csrf
                <button type="submit" class="kf-item kf-logout">{!! $svg('logout') !!}<span>Keluar</span></button>
            </form>
        @else
            <a href="{{ route('login') }}" class="kf-item kf-desktop-only">{!! $svg('login') !!}<span>Masuk</span></a>
            <a href="{{ route('register') }}" class="kf-item kf-register kf-desktop-only">{!! $svg('register') !!}<span>Daftar</span></a>
        @endauth

        {{-- Kontrol Mobile (Tema + Hamburger) --}}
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

    {{-- Dropdown Panel Kaca Cair Mobile --}}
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
            @foreach ($menu as $item)
                <a
                    href="{{ $item['url'] }}"
                    @click="mobileOpen = false"
                    class="kf-mobile-link {{ $item['active'] ? 'is-active' : '' }}"
                    @if ($item['active']) aria-current="page" @endif
                >
                    {!! $svg($item['icon']) !!}
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <div class="kf-mobile-sep"></div>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kf-mobile-link kf-mobile-danger">
                        {!! $svg('logout') !!}
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="kf-mobile-link">
                    {!! $svg('login') !!}
                    <span>Masuk</span>
                </a>
                <a href="{{ route('register') }}" class="kf-mobile-link is-active">
                    {!! $svg('register') !!}
                    <span>Daftar Akun</span>
                </a>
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