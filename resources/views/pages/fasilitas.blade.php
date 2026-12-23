<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fasilitas Kamar — KostFlow</title>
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

<div x-data="kfFacilitiesPage(@js($rooms))" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl space-y-6 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Cari kamar berdasarkan fasilitas</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Pilih fasilitas wajib yang kamu butuhkan — kamar yang cocok akan langsung disaring.
            </p>
        </div>

        {{-- Filter Chips Fasilitas --}}
        <div class="flex flex-wrap justify-center gap-2">
            <button
                type="button"
                @click="activeFacility = ''"
                :class="activeFacility === '' ? 'bg-teal-600 text-white dark:bg-teal-500 dark:text-zinc-950' : 'border border-zinc-200 bg-white text-zinc-600 dark:border-white/10 dark:bg-[#141923] dark:text-zinc-300'"
                class="rounded-full px-4 py-1.5 text-xs font-semibold transition"
            >
                Semua Fasilitas
            </button>
            @foreach ($facilities as $fac)
                <button
                    type="button"
                    @click="activeFacility = @js($fac)"
                    :class="activeFacility === @js($fac) ? 'bg-teal-600 text-white dark:bg-teal-500 dark:text-zinc-950' : 'border border-zinc-200 bg-white text-zinc-600 dark:border-white/10 dark:bg-[#141923] dark:text-zinc-300'"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition"
                >
                    {{ $fac }} ({{ $facilityCounts[$fac] }})
                </button>
            @endforeach
        </div>

        {{-- Grid Kamar --}}
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="room in filteredRooms" :key="room.id">
                <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-teal-500/40 dark:border-white/10 dark:bg-[#141923]">
                    <div>
                        <div class="relative aspect-video bg-gradient-to-br from-teal-700/80 via-zinc-900 to-zinc-950">
                            <template x-if="room.image">
                                <img :src="room.image" class="h-full w-full object-cover" :alt="room.property_name">
                            </template>
                            <span class="absolute left-3 top-3 rounded-full bg-black/55 px-2.5 py-0.5 text-[10.5px] font-semibold uppercase text-white backdrop-blur-sm" x-text="room.type"></span>
                            <button
                                type="button"
                                @click="toggleFav(room.id)"
                                class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-black/50 text-sm text-white backdrop-blur-sm transition hover:scale-105"
                                :aria-label="isFav(room.id) ? 'Hapus dari favorit' : 'Simpan ke favorit'"
                                x-text="isFav(room.id) ? '♥' : '♡'"
                            ></button>
                        </div>

                        <div class="p-4">
                            <h2 class="text-base font-bold" x-text="room.property_name + ' — Kamar ' + room.room_number"></h2>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400" x-text="room.city + ' · Lt. ' + room.floor + ' · ' + room.size"></p>

                            <div class="mt-3 flex flex-wrap gap-1">
                                <template x-for="fac in room.facilities" :key="fac">
                                    <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-[10.5px] text-zinc-600 dark:bg-white/10 dark:text-zinc-300" x-text="fac"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-zinc-100 px-4 py-3 dark:border-white/10">
                        <span class="text-sm font-extrabold tabular-nums text-teal-600 dark:text-teal-400" x-text="'Rp ' + Number(room.monthly_price).toLocaleString('id-ID') + '/bln'"></span>
                        <a :href="'/rooms/' + room.id" class="rounded-lg bg-teal-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-teal-700">
                            Detail →
                        </a>
                    </div>
                </article>
            </template>
        </div>

        <div x-show="filteredRooms.length === 0" x-cloak class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center text-sm text-zinc-500 dark:border-white/15 dark:bg-[#141923]">
            Tidak ada kamar dengan fasilitas tersebut.
        </div>
    </main>
</div>

<script>
    function kfFacilitiesPage(rooms) {
        return {
            rooms: rooms || [],
            activeFacility: '',
            favs: JSON.parse(localStorage.getItem('kostflow-favorites') || '[]'),
            isDark: document.documentElement.classList.contains('dark'),
            get filteredRooms() {
                if (!this.activeFacility) return this.rooms;
                return this.rooms.filter(r => (r.facilities || []).includes(this.activeFacility));
            },
            isFav(id) { return this.favs.includes(id); },
            toggleFav(id) {
                this.favs = this.isFav(id) ? this.favs.filter(x => x !== id) : [...this.favs, id];
                localStorage.setItem('kostflow-favorites', JSON.stringify(this.favs));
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