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
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
@endphp

<header class="kf-nav" x-data="kfNav({{ $activeIndex }})" @scroll.window.passive="scrolled = window.scrollY > 24">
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

        <button type="button" class="kf-item kf-theme" @click="toggleTheme($event)" aria-label="Ganti tema">
            <span class="kf-swap" x-show="!isDark">{!! $svg('moon') !!}<span>Gelap</span></span>
            <span class="kf-swap" x-show="isDark" x-cloak>{!! $svg('sun') !!}<span>Terang</span></span>
        </button>

        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="kf-item kf-logout">{!! $svg('logout') !!}<span>Keluar</span></button>
            </form>
        @else
            <a href="{{ route('login') }}" class="kf-item">{!! $svg('login') !!}<span>Masuk</span></a>
            <a href="{{ route('register') }}" class="kf-item kf-register">{!! $svg('register') !!}<span>Daftar</span></a>
        @endauth
    </div>
</header>

<script>
    function kfNav(active) {
        return {
            active,
            current: active,
            scrolled: window.scrollY > 24,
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