<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jelajah Lokasi — KostFlow</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet" />

    <script>
        (function () {
            const saved = localStorage.getItem('kostflow-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F6F7F9] text-zinc-900 antialiased transition-colors duration-300 dark:bg-[#0D1017] dark:text-zinc-100">

<div x-data="kfSimpleExplore()" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl space-y-8 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <span class="inline-flex rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                {{ $totalProperties }} properti · {{ $totalAvailable }} kamar tersedia
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Jelajah berdasarkan lokasi</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Temukan kost terdekat di kota pilihanmu lengkap dengan jumlah kamar kosong dan kisaran harga.
            </p>
        </div>

        <div class="space-y-8">
            @forelse ($cities as $area)
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-white/10">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight">{{ $area['city'] }}</h2>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $area['property_count'] }} kost · {{ $area['available_count'] }} kamar kosong · Mulai Rp {{ number_format($area['min_price'], 0, ',', '.') }}/bln
                            </p>
                        </div>
                        <a href="{{ route('home') }}" class="rounded-xl bg-teal-600/10 px-3.5 py-2 text-xs font-semibold text-teal-700 hover:bg-teal-600/20 dark:bg-teal-500/20 dark:text-teal-300">
                            Lihat di Katalog →
                        </a>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($area['properties'] as $prop)
                            <div class="flex flex-col justify-between rounded-xl border border-zinc-200/80 p-4 dark:border-white/10 dark:bg-white/5">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[10.5px] font-semibold uppercase dark:bg-white/10">{{ $prop['type'] }}</span>
                                        <span class="text-[11px] font-semibold {{ $prop['available_count'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400' }}">
                                            {{ $prop['available_count'] }} tersedia
                                        </span>
                                    </div>
                                    <h3 class="mt-3 text-base font-bold">{{ $prop['name'] }}</h3>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $prop['address'] }}</p>
                                </div>

                                <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-white/10">
                                    <span class="text-sm font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                        Rp {{ number_format($prop['min_price'], 0, ',', '.') }}<span class="text-[11px] font-medium text-zinc-400">/bln</span>
                                    </span>
                                    @if ($prop['first_room_id'])
                                        <a href="{{ route('rooms.show', $prop['first_room_id']) }}" class="text-xs font-semibold text-zinc-700 hover:text-teal-600 dark:text-zinc-200 dark:hover:text-teal-400">
                                            Cek Kamar →
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center text-sm text-zinc-500 dark:border-white/15 dark:bg-[#141923]">
                    Belum ada lokasi kost yang dipublikasikan.
                </div>
            @endforelse
        </div>
    </main>
</div>

<script>
    function kfSimpleExplore() {
        return {
            isDark: document.documentElement.classList.contains('dark'),
            toggleTheme(event) {
                const nextDark = !this.isDark;
                const apply = () => {
                    this.isDark = nextDark;
                    document.documentElement.classList.toggle('dark', nextDark);
                    localStorage.setItem('kostflow-theme', nextDark ? 'dark' : 'light');
                };
                if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    apply();
                    return;
                }
                const x = event?.clientX ?? window.innerWidth / 2;
                const y = event?.clientY ?? 32;
                const endRadius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
                const transition = document.startViewTransition(apply);
                transition.ready.then(() => {
                    document.documentElement.animate(
                        { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${endRadius}px at ${x}px ${y}px)`] },
                        { duration: 520, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', pseudoElement: '::view-transition-new(root)' }
                    );
                });
            }
        };
    }
</script>
@livewireScripts
</body>
</html>