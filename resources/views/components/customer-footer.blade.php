@php
    $rawWa = config('app.owner_whatsapp', '6281234567890');
    $cleanWa = preg_replace('/\D+/', '', (string) $rawWa) ?: '6281234567890';
    if (\Illuminate\Support\Str::startsWith($cleanWa, '0')) {
        $cleanWa = '62'.substr($cleanWa, 1);
    }
    $waUrl = "https://wa.me/{$cleanWa}?text=".urlencode('Halo Pengelola KostFlow, saya ingin bertanya seputar kost.');

    $link = fn (string $name, string $fallback = '#') => \Illuminate\Support\Facades\Route::has($name) ? route($name) : $fallback;
@endphp

<footer class="mt-16 border-t border-zinc-200/80 bg-white/70 text-zinc-600 backdrop-blur-sm transition-colors duration-300 dark:border-white/10 dark:bg-[#0D1017]/80 dark:text-zinc-400">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-14">
        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Kolom 1: Brand --}}
            <div class="min-w-0">
                <a href="{{ $link('home', url('/')) }}" class="inline-flex items-center gap-2.5 text-zinc-900 dark:text-zinc-100">
                    <img src="{{ asset('images/kostflow-logo.png') }}" alt="KostFlow" class="h-8 w-8 object-contain">
                    <span class="text-lg font-extrabold tracking-tight">KostFlow</span>
                </a>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-zinc-500 dark:text-zinc-400">
                    Temukan kost nyaman, kelola sewa, tagihan, dan laporan hunian dalam satu platform.
                </p>
            </div>

            {{-- Kolom 2: Jelajahi --}}
            <div class="min-w-0">
                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900 dark:text-zinc-100">Jelajahi</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <a href="{{ $link('home', url('/')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Katalog</a>
                    </li>
                    <li>
                        <a href="{{ $link('locations', url('/lokasi')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Lokasi</a>
                    </li>
                    <li>
                        <a href="{{ $link('facilities', url('/fasilitas')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Fasilitas</a>
                    </li>
                    @auth
                        <li>
                            <a href="{{ $link('favorites', url('/favorit')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Favorit</a>
                        </li>
                    @endauth
                </ul>
            </div>

            {{-- Kolom 3: Panduan & Layanan --}}
            <div class="min-w-0">
                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900 dark:text-zinc-100">Panduan &amp; Layanan</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <a href="{{ $link('guide', url('/panduan')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Cara Sewa</a>
                    </li>
                    <li>
                        <a href="{{ $link('help', url('/bantuan')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Bantuan</a>
                    </li>
                    @auth
                        <li>
                            <a href="{{ $link('tenant.invoices', url('/transaksi')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Transaksi</a>
                        </li>
                        <li>
                            <a href="{{ $link('tenant.tickets', url('/laporan')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Laporan</a>
                        </li>
                    @endauth
                </ul>
            </div>

            {{-- Kolom 4: Hubungi & Akses --}}
            <div class="min-w-0">
                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900 dark:text-zinc-100">Hubungi &amp; Akses</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-medium text-teal-600 transition hover:text-teal-700 dark:text-teal-400 dark:hover:text-teal-300">
                            <span>WhatsApp Pengelola</span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    </li>
                    @guest
                        <li>
                            <a href="{{ $link('login', url('/login')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Masuk</a>
                        </li>
                        <li>
                            <a href="{{ $link('register', url('/register')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Daftar</a>
                        </li>
                    @else
                        <li>
                            <a href="{{ $link('dashboard', url('/dashboard')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Dashboard</a>
                        </li>
                        <li>
                            <a href="{{ $link('customer.profile.edit', url('/profil')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Profil Saya</a>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 border-t border-zinc-200/80 pt-6 text-xs text-zinc-500 sm:flex-row sm:items-center dark:border-white/10 dark:text-zinc-400">
            <p>&copy; {{ date('Y') }} KostFlow. Seluruh hak cipta dilindungi.</p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ $link('privacy', url('/privasi')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Kebijakan Privasi</a>
                <a href="{{ $link('terms', url('/syarat-ketentuan')) }}" class="transition hover:text-teal-600 dark:hover:text-teal-400">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>
