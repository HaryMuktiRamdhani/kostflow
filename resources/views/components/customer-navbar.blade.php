@php
    $user = auth()->user();
    $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'owner', 'staff']);
    $dashboardUrl = $user
        ? ($isAdmin ? url('/admin') : (Route::has('dashboard') ? route('dashboard') : url('/dashboard')))
        : null;

    $profileUrl = Route::has('customer.profile.edit') ? route('customer.profile.edit') : url('/profil');
    $locationsUrl = Route::has('locations') ? route('locations') : url('/lokasi');
    $facilitiesUrl = Route::has('facilities') ? route('facilities') : url('/fasilitas');
    $favoritesUrl = Route::has('favorites') ? route('favorites') : url('/favorit');
    $transactionsUrl = Route::has('tenant.invoices') ? route('tenant.invoices') : url('/transaksi');
    $reportsUrl = Route::has('tenant.tickets') ? route('tenant.tickets') : url('/laporan');
    $guideUrl = Route::has('guide') ? route('guide') : url('/panduan');
    $helpUrl = Route::has('help') ? route('help') : url('/bantuan');

    // Resolusi foto profil yang aman & anti-pecah di semua halaman
    $avatarUrl = null;
    if ($user && !empty($user->avatar_path)) {
        $path = trim($user->avatar_path);

        if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            $avatarUrl = $path;
        } else {
            try {
                if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                    $size = \Illuminate\Support\Facades\Storage::disk('local')->size($path);
                    if ($size > 0 && $size <= 2 * 1024 * 1024) {
                        $mime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($path) ?: 'image/jpeg';
                        $bytes = \Illuminate\Support\Facades\Storage::disk('local')->get($path);
                        $avatarUrl = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                    } elseif (Route::has('profile.avatar')) {
                        $avatarUrl = route('profile.avatar', $user->id) . '?v=' . optional($user->updated_at)->timestamp;
                    }
                } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                    $avatarUrl = asset('storage/' . ltrim($path, '/')) . '?v=' . optional($user->updated_at)->timestamp;
                } elseif (Route::has('profile.avatar')) {
                    $avatarUrl = route('profile.avatar', $user->id) . '?v=' . optional($user->updated_at)->timestamp;
                }
            } catch (\Throwable $e) {
                $avatarUrl = Route::has('profile.avatar')
                    ? route('profile.avatar', $user->id) . '?v=' . optional($user->updated_at)->timestamp
                    : null;
            }
        }
    }

    $displayName = $user ? trim(explode(' ', $user->name)[0]) : '';
    $initials = $user
        ? collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('')
        : 'U';

    // Menu utama — Favorit & Dashboard hanya tampil setelah login
    $menu = [
        [
            'label' => 'Katalog',
            'icon' => 'home',
            'url' => route('home'),
            'active' => request()->routeIs('home'),
        ],
        [
            'label' => 'Lokasi',
            'icon' => 'map-pin',
            'url' => $locationsUrl,
            'active' => request()->routeIs('locations'),
        ],
        [
            'label' => 'Fasilitas',
            'icon' => 'sparkles',
            'url' => $facilitiesUrl,
            'active' => request()->routeIs('facilities'),
        ],
    ];

    if ($user) {
        $menu[] = [
            'label' => 'Favorit',
            'icon' => 'heart',
            'url' => $favoritesUrl,
            'active' => request()->routeIs('favorites'),
        ];
    }

    if (request()->routeIs('rooms.show')) {
        $menu[] = [
            'label' => 'Detail Kamar',
            'icon' => 'bed',
            'url' => url()->current(),
            'active' => true,
        ];
    }

    if ($user) {
        $menu[] = [
            'label' => 'Dashboard',
            'icon' => 'grid',
            'url' => $dashboardUrl,
            'active' => request()->routeIs('dashboard'),
        ];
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
        'map-pin' => '<path d="M20 10c0 5-8 12-8 12s-8-7-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'sparkles' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3Z"/><path d="M19 3v4M21 5h-4"/>',
        'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z"/>',
        'bed' => '<path d="M3 19V5M3 10h15a3 3 0 0 1 3 3v6M3 15h18M7 10v5"/>',
        'grid' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20a8 8 0 0 1 16 0"/>',
        'receipt' => '<path d="M4 3h16v18l-2.5-1.5L15 21l-3-1.5L9 21l-2.5-1.5L4 21V3Z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17l3 3 5.3-5.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-2.5Z"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 2-3 4"/><circle cx="12" cy="17" r=".5" fill="currentColor"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'login' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'register' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
    ];
    $svg = fn (string $name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
@endphp

<header
    class="kf-nav"
    x-data="kfNav({{ $activeIndex }})"
    @scroll.window.passive="scrolled = window.scrollY > 24"
    @keydown.escape.window="profileOpen = false; mobileOpen = false"
>
    {{-- Filter pembiasan kaca (dipakai di browser berbasis Chromium) --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <filter id="kf-lens" x="0" y="0" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
            <feImage x="0" y="0" result="map" preserveAspectRatio="none" />
            <feDisplacementMap in="SourceGraphic" in2="map" scale="56" xChannelSelector="R" yChannelSelector="G" />
        </filter>
    </svg>

    <div
        class="kf-bar kf-bar-desktop"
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
            <div class="kf-profile-wrap" @click.outside="profileOpen = false">
                <button
                    type="button"
                    class="kf-item kf-profile-btn"
                    :class="{ 'is-open': profileOpen }"
                    @click="profileOpen = !profileOpen"
                    :aria-expanded="profileOpen.toString()"
                    aria-haspopup="menu"
                    aria-label="Menu profil"
                >
                    <span class="kf-profile-top">
                        @if ($avatarUrl)
                            <img
                                src="{{ $avatarUrl }}"
                                alt="{{ $user->name }}"
                                class="kf-avatar-img"
                                onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}"
                            >
                            <span class="kf-avatar-fallback" aria-hidden="true" style="display:none">{{ $initials }}</span>
                        @else
                            <span class="kf-avatar-fallback" aria-hidden="true">{{ $initials }}</span>
                        @endif
                    </span>
                    <span class="kf-profile-label">
                        <span class="kf-profile-name">{{ $displayName }}</span>
                        <span class="kf-chevron" :class="{ 'is-rot': profileOpen }">{!! $svg('chevron-down') !!}</span>
                    </span>
                </button>

                <div
                    class="kf-dropdown"
                    x-show="profileOpen"
                    x-cloak
                    x-transition:enter="kf-dd-enter"
                    x-transition:enter-start="kf-dd-start"
                    x-transition:enter-end="kf-dd-end"
                    x-transition:leave="kf-dd-leave"
                    x-transition:leave-start="kf-dd-end"
                    x-transition:leave-end="kf-dd-start"
                    role="menu"
                >
                    <div class="kf-dd-head">
                        @if ($avatarUrl)
                            <img
                                src="{{ $avatarUrl }}"
                                alt="{{ $user->name }}"
                                class="kf-dd-avatar"
                                onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}"
                            >
                            <span class="kf-dd-avatar kf-dd-avatar-fb" aria-hidden="true" style="display:none">{{ $initials }}</span>
                        @else
                            <span class="kf-dd-avatar kf-dd-avatar-fb" aria-hidden="true">{{ $initials }}</span>
                        @endif
                        <div class="kf-dd-meta">
                            <p class="kf-dd-name">{{ $user->name }}</p>
                            <p class="kf-dd-email">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="kf-dd-sep"></div>

                    <p class="kf-dd-label">Akun</p>
                    <a href="{{ $profileUrl }}" role="menuitem" class="kf-dd-link {{ request()->routeIs('customer.profile.edit') ? 'is-active' : '' }}">
                        {!! $svg('user') !!}
                        <span>Profil Saya</span>
                    </a>

                    <div class="kf-dd-sep"></div>

                    <p class="kf-dd-label">Keuangan & Layanan</p>
                    <a href="{{ $transactionsUrl }}" role="menuitem" class="kf-dd-link {{ request()->routeIs('tenant.invoices') ? 'is-active' : '' }}">
                        {!! $svg('receipt') !!}
                        <span>Transaksi</span>
                    </a>
                    <a href="{{ $reportsUrl }}" role="menuitem" class="kf-dd-link {{ request()->routeIs('tenant.tickets') ? 'is-active' : '' }}">
                        {!! $svg('wrench') !!}
                        <span>Laporan</span>
                    </a>

                    <div class="kf-dd-sep"></div>

                    <p class="kf-dd-label">Panduan & Bantuan</p>
                    <a href="{{ $guideUrl }}" role="menuitem" class="kf-dd-link {{ request()->routeIs('guide') ? 'is-active' : '' }}">
                        {!! $svg('compass') !!}
                        <span>Cara Sewa</span>
                    </a>
                    <a href="{{ $helpUrl }}" role="menuitem" class="kf-dd-link {{ request()->routeIs('help') ? 'is-active' : '' }}">
                        {!! $svg('help') !!}
                        <span>Bantuan</span>
                    </a>

                    <div class="kf-dd-sep"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" role="menuitem" class="kf-dd-link kf-dd-logout">
                            {!! $svg('logout') !!}
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        @else
            <a href="{{ route('login') }}" class="kf-item">{!! $svg('login') !!}<span>Masuk</span></a>
            <a href="{{ route('register') }}" class="kf-item kf-register">{!! $svg('register') !!}<span>Daftar</span></a>
        @endauth
    </div>

    {{-- Navbar Mobile (< 768px) --}}
    <div class="kf-mobile-shell" @click.outside="mobileOpen = false">
        <div class="kf-bar kf-bar-mobile" :class="{ 'is-scrolled': scrolled }">
            <a href="{{ route('home') }}" class="kf-brand" aria-label="Beranda KostFlow">
                <img src="{{ asset('images/kostflow-logo.png') }}?v=2" alt="">
                <span>KostFlow</span>
            </a>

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
                    <span x-show="mobileOpen" x-cloak>{!! $svg('x') !!}</span>
                </button>
            </div>
        </div>

        <div
            class="kf-mobile-drawer"
            x-show="mobileOpen"
            x-cloak
            x-transition:enter="kf-dd-enter"
            x-transition:enter-start="kf-dd-start"
            x-transition:enter-end="kf-dd-end"
            x-transition:leave="kf-dd-leave"
            x-transition:leave-start="kf-dd-end"
            x-transition:leave-end="kf-dd-start"
        >
            @auth
                <div class="kf-dd-head">
                    @if ($avatarUrl)
                        <img
                            src="{{ $avatarUrl }}"
                            alt="{{ $user->name }}"
                            class="kf-dd-avatar"
                            onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='inline-flex';}"
                        >
                        <span class="kf-dd-avatar kf-dd-avatar-fb" aria-hidden="true" style="display:none">{{ $initials }}</span>
                    @else
                        <span class="kf-dd-avatar kf-dd-avatar-fb" aria-hidden="true">{{ $initials }}</span>
                    @endif
                    <div class="kf-dd-meta">
                        <p class="kf-dd-name">{{ $user->name }}</p>
                        <p class="kf-dd-email">{{ $user->email }}</p>
                    </div>
                </div>
                <div class="kf-dd-sep"></div>
            @endauth

            <p class="kf-dd-label">Jelajahi</p>
            @foreach ($menu as $item)
                <a href="{{ $item['url'] }}" class="kf-dd-link {{ $item['active'] ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg($item['icon']) !!}
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            @auth
                <div class="kf-dd-sep"></div>
                <p class="kf-dd-label">Akun</p>
                <a href="{{ $profileUrl }}" class="kf-dd-link {{ request()->routeIs('customer.profile.edit') ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg('user') !!}
                    <span>Profil Saya</span>
                </a>

                <div class="kf-dd-sep"></div>
                <p class="kf-dd-label">Keuangan & Layanan</p>
                <a href="{{ $transactionsUrl }}" class="kf-dd-link {{ request()->routeIs('tenant.invoices') ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg('receipt') !!}
                    <span>Transaksi</span>
                </a>
                <a href="{{ $reportsUrl }}" class="kf-dd-link {{ request()->routeIs('tenant.tickets') ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg('wrench') !!}
                    <span>Laporan</span>
                </a>

                <div class="kf-dd-sep"></div>
                <p class="kf-dd-label">Panduan & Bantuan</p>
                <a href="{{ $guideUrl }}" class="kf-dd-link {{ request()->routeIs('guide') ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg('compass') !!}
                    <span>Cara Sewa</span>
                </a>
                <a href="{{ $helpUrl }}" class="kf-dd-link {{ request()->routeIs('help') ? 'is-active' : '' }}" @click="mobileOpen = false">
                    {!! $svg('help') !!}
                    <span>Bantuan</span>
                </a>

                <div class="kf-dd-sep"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="kf-dd-link kf-dd-logout">
                        {!! $svg('logout') !!}
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <div class="kf-dd-sep"></div>
                <div class="kf-mobile-auth">
                    <a href="{{ route('login') }}" class="kf-dd-link" @click="mobileOpen = false">
                        {!! $svg('login') !!}
                        <span>Masuk</span>
                    </a>
                    <a href="{{ route('register') }}" class="kf-dd-link kf-dd-register" @click="mobileOpen = false">
                        {!! $svg('register') !!}
                        <span>Daftar</span>
                    </a>
                </div>
            @endauth
        </div>
    </div>
</header>

<style>
    .kf-bar-mobile,
    .kf-mobile-shell { display: none; }

    .kf-profile-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    /* Sejajarkan vertikal tombol profil persis seperti item navbar lain (ikon di atas, teks di bawah) */
    .kf-bar-desktop .kf-profile-btn {
        display: inline-flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer;
        border: 0;
        background: transparent;
    }

    .kf-bar-desktop .kf-profile-top {
        width: 20px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .kf-avatar-img,
    .kf-avatar-fallback {
        width: 20px !important;
        height: 20px !important;
        border-radius: 999px !important;
        object-fit: cover !important;
        flex-shrink: 0;
        border: 1.5px solid rgba(255, 255, 255, 0.38);
    }

    .kf-avatar-img {
        display: block;
    }

    .kf-avatar-fallback {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-size: 0.6rem;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 0;
        padding: 0;
        margin: 0;
        color: #fff;
        background: linear-gradient(135deg, #0d9488, #0f766e);
    }

    .kf-bar-desktop .kf-profile-label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 2px !important;
        white-space: nowrap !important;
        line-height: 1 !important;
    }

    .kf-bar-desktop .kf-profile-name {
        max-width: 5.75rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        line-height: 1 !important;
    }

    .kf-bar-desktop .kf-chevron {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 11px !important;
        height: 11px !important;
        flex-shrink: 0;
    }

    .kf-bar-desktop .kf-chevron svg {
        width: 11px !important;
        height: 11px !important;
        display: block;
        transition: transform 0.2s ease;
    }

    .kf-bar-desktop .kf-chevron.is-rot svg {
        transform: rotate(180deg);
    }

    .kf-dropdown,
    .kf-mobile-drawer {
        background: rgba(12, 16, 26, 0.90);
        backdrop-filter: blur(28px) saturate(180%);
        -webkit-backdrop-filter: blur(28px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.16);
        box-shadow: 0 22px 54px rgba(0, 0, 0, 0.52), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        border-radius: 1.25rem;
        padding: 0.55rem;
        color: rgba(255, 255, 255, 0.94);
    }

    html:not(.dark) .kf-dropdown,
    html:not(.dark) .kf-mobile-drawer {
        background: rgba(255, 255, 255, 0.94);
        border-color: rgba(15, 23, 42, 0.12);
        box-shadow: 0 22px 54px rgba(15, 23, 42, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        color: rgba(15, 23, 42, 0.92);
    }

    .kf-dropdown {
        position: absolute;
        top: calc(100% + 0.85rem);
        right: -0.35rem;
        width: 15.5rem;
        z-index: 80;
    }

    .kf-dd-head {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.45rem 0.5rem 0.5rem;
    }

    .kf-dd-avatar {
        width: 2.35rem;
        height: 2.35rem;
        border-radius: 999px;
        object-fit: cover;
        flex-shrink: 0;
        border: 1.5px solid rgba(255, 255, 255, 0.28);
        display: block;
    }

    /* Ditulis SETELAH .kf-dd-avatar agar display: inline-flex tidak tertimpa */
    .kf-dd-avatar.kf-dd-avatar-fb {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-size: 0.9rem;
        font-weight: 700;
        line-height: 1;
        letter-spacing: 0;
        padding: 0;
        margin: 0;
        color: #fff;
        background: linear-gradient(135deg, #0d9488, #0f766e);
    }

    .kf-dd-meta {
        min-width: 0;
    }

    .kf-dd-name {
        margin: 0;
        font-size: 0.85rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .kf-dd-email {
        margin: 0.1rem 0 0;
        font-size: 0.72rem;
        opacity: 0.68;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .kf-dd-sep {
        height: 1px;
        margin: 0.35rem 0.3rem;
        background: rgba(255, 255, 255, 0.12);
    }

    html:not(.dark) .kf-dd-sep {
        background: rgba(15, 23, 42, 0.1);
    }

    .kf-dd-label {
        margin: 0;
        padding: 0.3rem 0.6rem 0.2rem;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        opacity: 0.55;
    }

    .kf-dd-link {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.52rem 0.65rem;
        border-radius: 0.8rem;
        font-size: 0.84rem;
        font-weight: 500;
        text-decoration: none;
        color: inherit;
        background: transparent;
        border: 0;
        cursor: pointer;
        text-align: left;
        transition: background 0.18s ease, color 0.18s ease;
    }

    .kf-dd-link svg {
        width: 1rem;
        height: 1rem;
        flex-shrink: 0;
        opacity: 0.85;
    }

    .kf-dd-link:hover,
    .kf-dd-link.is-active {
        background: rgba(20, 184, 166, 0.18);
        color: #5eead4;
    }

    html:not(.dark) .kf-dd-link:hover,
    html:not(.dark) .kf-dd-link.is-active {
        background: rgba(13, 148, 136, 0.12);
        color: #0f766e;
    }

    .kf-dd-logout:hover {
        background: rgba(239, 68, 68, 0.16) !important;
        color: #fca5a5 !important;
    }

    html:not(.dark) .kf-dd-logout:hover {
        background: rgba(220, 38, 38, 0.1) !important;
        color: #b91c1c !important;
    }

    .kf-dd-register {
        background: rgba(20, 184, 166, 0.22);
        color: #99f6e4;
    }

    html:not(.dark) .kf-dd-register {
        background: rgba(13, 148, 136, 0.14);
        color: #0f766e;
    }

    .kf-dd-enter { transition: opacity 0.18s ease, transform 0.18s ease; }
    .kf-dd-leave { transition: opacity 0.14s ease, transform 0.14s ease; }
    .kf-dd-start { opacity: 0; transform: translateY(-6px) scale(0.97); }
    .kf-dd-end { opacity: 1; transform: translateY(0) scale(1); }

    @media (max-width: 767px) {
        .kf-bar-desktop { display: none !important; }
        .kf-mobile-shell {
            display: block;
            width: 100%;
            max-width: 100%;
            position: relative;
        }
        .kf-bar-mobile {
            display: flex !important;
            width: 100%;
            justify-content: space-between;
            align-items: center;
            padding: 0.45rem 0.65rem 0.45rem 0.85rem;
        }
        .kf-mobile-actions {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .kf-icon-btn {
            width: 2.25rem;
            height: 2.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.08);
            color: inherit;
            cursor: pointer;
        }
        html:not(.dark) .kf-icon-btn {
            border-color: rgba(15, 23, 42, 0.12);
            background: rgba(15, 23, 42, 0.05);
        }
        .kf-icon-btn svg {
            width: 1.05rem;
            height: 1.05rem;
        }
        .kf-mobile-drawer {
            margin-top: 0.6rem;
            width: 100%;
            max-height: calc(100vh - 5.5rem);
            overflow-y: auto;
        }
        .kf-mobile-auth {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.4rem;
        }
    }
</style>

<script>
    function kfNav(active) {
        return {
            active,
            current: active,
            scrolled: window.scrollY > 24,
            profileOpen: false,
            mobileOpen: false,
            pill: 'opacity: 0',

            init() {
                this.$nextTick(() => {
                    if (!this.$refs.bar) return;
                    new ResizeObserver(() => {
                        this.place(this.current);
                        this.lens();
                    }).observe(this.$refs.bar, { box: 'border-box' });
                });
            },

            place(i) {
                this.current = i;
                if (!this.$refs.menu) return;
                const el = this.$refs.menu.querySelector(`[data-i="${i}"]`);
                this.pill = el
                    ? `opacity: 1; width: ${el.offsetWidth}px; transform: translateX(${el.offsetLeft}px)`
                    : 'opacity: 0';
            },

            // Membuat peta pembiasan sesuai ukuran navbar: tepi kaca membelokkan latar belakang
            lens() {
                if (!/Chrome\//.test(navigator.userAgent)) return;
                const bar = this.$refs.bar;
                if (!bar) return;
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
                if (!filter) return;
                const image = filter.querySelector('feImage');
                if (!image) return;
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