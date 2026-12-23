<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KostFlow — Temukan Hunian Kost Modern</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">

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
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }
        ::view-transition-old(root) { z-index: 1; }
        ::view-transition-new(root) { z-index: 9999; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F6F7F9] text-zinc-900 antialiased transition-colors duration-300 dark:bg-[#0D1017] dark:text-zinc-100">

<div
    x-data="kostFlowCatalog()"
    @keydown.escape.window="bookingModal = null; selectedProperty = null"
    class="min-h-screen"
>
    {{-- Sticky Glass Navbar --}}
    <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-xl dark:border-white/10 dark:bg-[#0D1017]/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <img
                    src="{{ asset('images/kostflow-logo.png') }}"
                    alt="KostFlow"
                    class="h-9 w-9 object-contain"
                >
                <span class="text-lg font-bold tracking-tight">KostFlow</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    @click="toggleTheme($event)"
                    aria-label="Ganti tema"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-100 active:scale-95 dark:border-white/10 dark:bg-white/5 dark:text-zinc-300 dark:hover:bg-white/10"
                >
                    <span x-show="!isDark">🌙</span>
                    <span x-show="isDark" x-cloak>☀️</span>
                </button>

                @auth
                    <a
                        href="{{ auth()->user()->hasAnyRole(['super_admin', 'owner', 'staff']) ? url('/admin') : url('/dashboard') }}"
                        class="rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700 active:scale-[0.98] dark:bg-teal-500 dark:text-zinc-950 dark:hover:bg-teal-400"
                    >
                        Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded-xl px-3.5 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-white/10"
                    >
                        Masuk
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-700 active:scale-[0.98] dark:bg-teal-500 dark:text-zinc-950 dark:hover:bg-teal-400"
                    >
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash & Validation Messages --}}
    @if (session('error') || session('success') || $errors->any())
        <div class="mx-auto max-w-6xl space-y-2 px-4 pt-5 sm:px-6">
            @if (session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                    {{ session('error') }}
                </div>
            @endif
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Hero & Search Bar --}}
    <section class="mx-auto max-w-6xl px-4 pb-8 pt-12 sm:px-6 sm:pt-16">
        <div class="max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-teal-500"></span>
                Ketersediaan kamar real-time
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-5xl sm:leading-[1.12]">
                Cari kost nyaman,<br class="hidden sm:block"> kelola sewa tanpa ribet.
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-zinc-600 sm:text-base dark:text-zinc-400">
                Transparansi harga, status kamar langsung dari pengelola, hingga tagihan dan laporan kerusakan dalam satu tempat.
            </p>
        </div>

        {{-- Unified Search Panel --}}
        <div class="mt-8 rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-[#141923]">
            <div class="grid gap-3 md:grid-cols-12 md:items-center">
                <div class="md:col-span-5">
                    <input
                        x-model="search"
                        type="text"
                        placeholder="Cari nama kost, kota, atau alamat..."
                        class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-2.5 text-sm outline-none transition focus:border-teal-500 focus:bg-white dark:border-white/10 dark:bg-white/5 dark:focus:bg-[#0D1017]"
                    >
                </div>

                <div class="flex flex-wrap gap-1.5 md:col-span-4">
                    @foreach (['all' => 'Semua', 'campur' => 'Campur', 'putri' => 'Putri', 'putra' => 'Putra'] as $val => $label)
                        <button
                            type="button"
                            @click="type = '{{ $val }}'"
                            :class="type === '{{ $val }}'
                                ? 'bg-teal-600 text-white shadow-sm dark:bg-teal-500 dark:text-zinc-950'
                                : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200/70 dark:bg-white/5 dark:text-zinc-300 dark:hover:bg-white/10'"
                            class="rounded-xl px-3.5 py-2 text-xs font-semibold transition active:scale-95"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="md:col-span-3">
                    <div class="flex items-center justify-between text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                        <span>Maks. harga</span>
                        <span class="tabular-nums font-semibold text-teal-600 dark:text-teal-400" x-text="formatRp(maxPrice)"></span>
                    </div>
                    <input
                        x-model.number="maxPrice"
                        type="range"
                        min="1000000"
                        max="3500000"
                        step="100000"
                        class="mt-1 w-full accent-teal-600 dark:accent-teal-400"
                    >
                </div>
            </div>
        </div>
    </section>

    {{-- Grid Properti --}}
    <main class="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">
                Menampilkan <span class="font-bold text-zinc-900 dark:text-white" x-text="filtered.length"></span> properti
            </h2>
            <button
                type="button"
                x-show="search || type !== 'all' || maxPrice < 3000000"
                x-cloak
                @click="search = ''; type = 'all'; maxPrice = 3000000"
                class="text-xs font-semibold text-teal-600 hover:underline dark:text-teal-400"
            >
                Reset filter
            </button>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="prop in filtered" :key="prop.id">
                <article
                    @click="selectedProperty = prop"
                    class="group flex cursor-pointer flex-col justify-between rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-teal-500/40 hover:shadow-xl hover:shadow-zinc-900/5 active:scale-[0.99] dark:border-white/10 dark:bg-[#141923] dark:hover:border-teal-400/40"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span
                                class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-600 dark:bg-white/10 dark:text-zinc-300"
                                x-text="prop.type"
                            ></span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                <span x-text="prop.available_count + ' kosong'"></span>
                            </span>
                        </div>

                        <h3 class="mt-4 text-lg font-bold tracking-tight transition group-hover:text-teal-600 dark:group-hover:text-teal-400" x-text="prop.name"></h3>
                        <p class="mt-1 text-xs font-medium text-zinc-500 dark:text-zinc-400" x-text="prop.city + ' · ' + prop.address"></p>
                        <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400" x-text="prop.description"></p>
                    </div>

                    <div class="mt-5 flex items-end justify-between border-t border-zinc-100 pt-4 dark:border-white/10">
                        <div>
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Mulai dari</p>
                            <p class="text-base font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                <span x-text="formatRp(prop.min_price)"></span>
                                <span class="text-xs font-medium text-zinc-400">/bln</span>
                            </p>
                        </div>
                        <span class="rounded-xl bg-zinc-100 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition group-hover:bg-teal-600 group-hover:text-white dark:bg-white/10 dark:text-zinc-200 dark:group-hover:bg-teal-500 dark:group-hover:text-zinc-950">
                            Lihat kamar →
                        </span>
                    </div>
                </article>
            </template>
        </div>

        {{-- Empty State --}}
        <div
            x-show="filtered.length === 0"
            x-cloak
            class="mt-8 rounded-2xl border border-dashed border-zinc-300 bg-white/60 p-12 text-center dark:border-white/15 dark:bg-white/5"
        >
            <p class="text-base font-semibold">Tidak ada kost yang cocok dengan filter</p>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Coba ubah kata kunci atau naikkan batas harga maksimal.</p>
            <button
                type="button"
                @click="search = ''; type = 'all'; maxPrice = 3000000"
                class="mt-4 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950"
            >
                Tampilkan Semua Properti
            </button>
        </div>
    </main>

    {{-- Slide-Over Detail Properti & Daftar Kamar --}}
    <div
        x-show="selectedProperty !== null"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="selectedProperty = null"
        class="fixed inset-0 z-50 flex justify-end bg-black/50 backdrop-blur-sm"
    >
        <div
            x-show="selectedProperty !== null"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="flex h-full w-full max-w-md flex-col overflow-y-auto border-l border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]"
        >
            <div class="flex items-start justify-between border-b border-zinc-200 pb-4 dark:border-white/10">
                <div>
                    <span class="text-xs font-semibold uppercase text-teal-600 dark:text-teal-400" x-text="selectedProperty?.type + ' · ' + selectedProperty?.city"></span>
                    <h2 class="mt-0.5 text-xl font-bold tracking-tight" x-text="selectedProperty?.name"></h2>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400" x-text="selectedProperty?.address"></p>
                </div>
                <button
                    type="button"
                    @click="selectedProperty = null"
                    class="rounded-xl border border-zinc-200 px-2.5 py-1 text-sm text-zinc-500 transition hover:bg-zinc-100 dark:border-white/10 dark:hover:bg-white/10"
                >
                    ✕
                </button>
            </div>

            <div class="mt-5 space-y-5">
                <div>
                    <h3 class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-400">Daftar Kamar</h3>
                    <div class="space-y-2.5">
                        <template x-for="room in (selectedProperty?.rooms || [])" :key="room.id">
                            <div class="rounded-xl border border-zinc-200 p-3.5 dark:border-white/10 dark:bg-white/5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold tabular-nums">
                                        Kamar <span x-text="room.room_number"></span>
                                        <span class="ml-1 text-xs font-normal text-zinc-400" x-text="'Lt. ' + room.floor + ' · ' + (room.size || '-')"></span>
                                    </span>
                                    <span
                                        :class="room.status === 'available'
                                            ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
                                            : 'bg-zinc-100 text-zinc-500 dark:bg-white/10 dark:text-zinc-400'"
                                        class="rounded-full px-2 py-0.5 text-[10.5px] font-semibold"
                                        x-text="room.status === 'available' ? 'Tersedia' : (room.status === 'booked' ? 'Dipesan' : (room.status === 'maintenance' ? 'Perbaikan' : 'Terisi'))"
                                    ></span>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    <template x-for="fac in (room.facilities || [])" :key="fac">
                                        <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-[10.5px] text-zinc-600 dark:bg-white/10 dark:text-zinc-300" x-text="fac"></span>
                                    </template>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold tabular-nums text-teal-600 dark:text-teal-400" x-text="formatRp(room.monthly_price) + '/bln'"></span>
                                    <div class="flex items-center gap-1.5">
                                        <a
                                            :href="'/rooms/' + room.id"
                                            class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10"
                                        >
                                            Detail &amp; Galeri
                                        </a>
                                        <template x-if="room.status === 'available'">
                                            @auth
                                                <button
                                                    type="button"
                                                    @click="openBookingModal(selectedProperty, room)"
                                                    class="rounded-lg bg-teal-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-teal-700 active:scale-95 dark:bg-teal-500 dark:text-zinc-950"
                                                >
                                                    Ajukan Sewa
                                                </button>
                                            @else
                                                <a
                                                    href="{{ route('register') }}"
                                                    class="rounded-lg bg-teal-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950"
                                                >
                                                    Ajukan Sewa
                                                </a>
                                            @endauth
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Pengajuan Sewa --}}
    @auth
        <div
            x-show="bookingModal !== null"
            x-cloak
            x-transition.opacity.duration.200ms
            @click.self="bookingModal = null"
            class="fixed inset-0 z-60 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
        >
            <div
                x-show="bookingModal !== null"
                x-transition.scale.origin.center.duration.200ms
                class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]"
            >
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase text-teal-600 dark:text-teal-400" x-text="bookingModal?.propertyName"></p>
                        <h3 class="text-lg font-bold" x-text="'Konfirmasi Sewa Kamar ' + (bookingModal?.roomNumber || '')"></h3>
                    </div>
                    <button type="button" @click="bookingModal = null" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
                </div>

                <div class="mb-4 space-y-1.5 rounded-xl bg-zinc-50 p-3.5 text-xs dark:bg-white/5">
                    <div class="flex justify-between">
                        <span class="text-zinc-500 dark:text-zinc-400">Sewa bulan pertama</span>
                        <span class="font-semibold tabular-nums" x-text="formatRp(bookingModal?.monthlyPrice)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500 dark:text-zinc-400">Deposit jaminan</span>
                        <span class="font-semibold tabular-nums" x-text="formatRp(bookingModal?.depositAmount)"></span>
                    </div>
                    <div class="mt-2 flex justify-between border-t border-zinc-200 pt-2 text-sm font-extrabold dark:border-white/10">
                        <span>Total Tagihan Pertama</span>
                        <span class="tabular-nums text-teal-600 dark:text-teal-400" x-text="formatRp((bookingModal?.monthlyPrice || 0) + (bookingModal?.depositAmount || 0))"></span>
                    </div>
                </div>

                <form
                    method="POST"
                    :action="'/rooms/' + (bookingModal?.roomId || '') + '/book'"
                    @submit="submittingBooking = true"
                    class="space-y-3.5"
                >
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Tanggal Mulai Masuk</label>
                        <input
                            type="date"
                            name="start_date"
                            required
                            min="{{ now('Asia/Jakarta')->toDateString() }}"
                            max="{{ now('Asia/Jakarta')->addDays(30)->toDateString() }}"
                            value="{{ now('Asia/Jakarta')->toDateString() }}"
                            class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5"
                        >
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">No. WhatsApp Aktif</label>
                        <input
                            type="tel"
                            name="whatsapp"
                            required
                            placeholder="081234567890"
                            class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5"
                        >
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Catatan untuk Pengelola (opsional)</label>
                        <textarea
                            name="notes"
                            rows="2"
                            maxlength="500"
                            placeholder="Contoh: Rencana pindahan jam 10 pagi"
                            class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5"
                        ></textarea>
                    </div>

                    <p class="text-[11px] leading-relaxed text-zinc-500 dark:text-zinc-400">
                        Kamar ditahan selama <strong>24 jam</strong> dan invoice pertama langsung diterbitkan di dashboard. Jika melewati batas waktu, pengajuan batal otomatis.
                    </p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="bookingModal = null" class="rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Batal</button>
                        <button
                            type="submit"
                            :disabled="submittingBooking"
                            class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60 dark:bg-teal-500 dark:text-zinc-950"
                            x-text="submittingBooking ? 'Memproses...' : 'Konfirmasi Ajukan Sewa'"
                        ></button>
                    </div>
                </form>
            </div>
        </div>
    @endauth
</div>

<script>
    window.kostFlowProperties = @json($properties);

    function kostFlowCatalog() {
        return {
            search: '',
            type: 'all',
            maxPrice: 3000000,
            isDark: document.documentElement.classList.contains('dark'),
            selectedProperty: null,
            bookingModal: null,
            submittingBooking: false,
            properties: window.kostFlowProperties || [],

            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.properties.filter(p => {
                    const matchSearch = !q
                        || p.name.toLowerCase().includes(q)
                        || p.city.toLowerCase().includes(q)
                        || p.address.toLowerCase().includes(q);
                    const matchType = this.type === 'all' || p.type === this.type;
                    const matchPrice = Number(p.min_price) <= Number(this.maxPrice);
                    return matchSearch && matchType && matchPrice;
                });
            },

            openBookingModal(property, room) {
                this.submittingBooking = false;
                this.bookingModal = {
                    propertyName: property?.name || '',
                    roomId: room.id,
                    roomNumber: room.room_number,
                    monthlyPrice: Number(room.monthly_price || 0),
                    depositAmount: Number(room.deposit_amount || 0),
                };
            },

            formatRp(n) {
                return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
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
                const endRadius = Math.hypot(
                    Math.max(x, window.innerWidth - x),
                    Math.max(y, window.innerHeight - y)
                );

                const transition = document.startViewTransition(apply);
                transition.ready.then(() => {
                    document.documentElement.animate(
                        {
                            clipPath: [
                                `circle(0px at ${x}px ${y}px)`,
                                `circle(${endRadius}px at ${x}px ${y}px)`
                            ]
                        },
                        {
                            duration: 520,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            pseudoElement: '::view-transition-new(root)'
                        }
                    );
                });
            }
        };
    }
</script>

@livewireScripts
</body>
</html>