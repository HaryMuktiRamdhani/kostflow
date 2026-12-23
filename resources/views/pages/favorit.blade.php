<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kamar Favorit — KostFlow</title>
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

<div x-data="kfFavoritesPage(@js($rooms))" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl space-y-6 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Simpanan Kamu</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Kamar Favorit</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Kamar yang kamu simpan dari halaman Fasilitas akan muncul di sini.</p>
            </div>
            <button
                type="button"
                x-show="savedRooms.length > 0"
                x-cloak
                @click="clearAll()"
                class="rounded-xl border border-rose-500/30 px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
            >
                Hapus Semua
            </button>
        </div>

        <div x-show="savedRooms.length > 0" x-cloak class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="room in savedRooms" :key="room.id">
                <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <div>
                        <div class="relative aspect-video bg-gradient-to-br from-teal-700/80 via-zinc-900 to-zinc-950">
                            <template x-if="room.image">
                                <img :src="room.image" class="h-full w-full object-cover" :alt="room.property_name">
                            </template>
                            <button
                                type="button"
                                @click="removeFav(room.id)"
                                class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-black/55 text-sm text-rose-400 backdrop-blur-sm"
                                title="Hapus dari favorit"
                            >♥</button>
                        </div>
                        <div class="p-4">
                            <h2 class="text-base font-bold" x-text="room.property_name + ' — Kamar ' + room.room_number"></h2>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400" x-text="room.city + ' · ' + room.size"></p>
                            <div class="mt-2.5 flex flex-wrap gap-1">
                                <template x-for="fac in room.facilities" :key="fac">
                                    <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-[10.5px] text-zinc-600 dark:bg-white/10 dark:text-zinc-300" x-text="fac"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-100 px-4 py-3 dark:border-white/10">
                        <span class="text-sm font-extrabold tabular-nums text-teal-600 dark:text-teal-400" x-text="'Rp ' + Number(room.monthly_price).toLocaleString('id-ID') + '/bln'"></span>
                        <a :href="'/rooms/' + room.id" class="rounded-lg bg-teal-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-teal-700">Lihat Detail →</a>
                    </div>
                </article>
            </template>
        </div>

        <div x-show="savedRooms.length === 0" x-cloak class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-white/15 dark:bg-[#141923]">
            <h2 class="text-lg font-bold">Belum ada kamar favorit</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500 dark:text-zinc-400">
                Tekan ikon hati (♡) di halaman Fasilitas untuk menyimpan kamar incaranmu agar mudah dibandingkan.
            </p>
            <a href="{{ route('facilities') }}" class="mt-5 inline-block rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">
                Jelajahi Fasilitas →
            </a>
        </div>
    </main>
</div>

<script>
    function kfFavoritesPage(rooms) {
        return {
            rooms: rooms || [],
            favs: JSON.parse(localStorage.getItem('kostflow-favorites') || '[]'),
            isDark: document.documentElement.classList.contains('dark'),
            get savedRooms() {
                return this.rooms.filter(r => this.favs.includes(r.id));
            },
            removeFav(id) {
                this.favs = this.favs.filter(x => x !== id);
                localStorage.setItem('kostflow-favorites', JSON.stringify(this.favs));
            },
            clearAll() {
                if (!confirm('Hapus semua kamar dari daftar favorit?')) return;
                this.favs = [];
                localStorage.setItem('kostflow-favorites', '[]');
            },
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