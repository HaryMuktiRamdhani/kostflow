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
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-zinc-900 antialiased transition-colors duration-300 dark:bg-slate-950 dark:text-zinc-100">

<div
    x-data="kostFlowCatalog()"
    @keydown.escape.window="bookingModal = null; selectedProperty = null"
    class="min-h-screen"
>
    <x-customer-navbar />

    {{-- Hero --}}
    @php
        $slides = collect([1, 2, 3])
            ->map(fn ($n) => "images/hero/hero-{$n}.jpg")
            ->filter(fn ($path) => file_exists(public_path($path)))
            ->values();
    @endphp
    <section
        class="relative isolate flex min-h-[34rem] items-center justify-center overflow-hidden rounded-b-[2.5rem] bg-linear-to-br from-teal-900 via-slate-900 to-slate-950 px-4 pb-28 pt-32 text-center text-white sm:min-h-[40rem]"
        x-data="{ slide: 0, total: {{ $slides->count() }}, timer: null,
            start() {
                clearInterval(this.timer);
                if (this.total > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    this.timer = setInterval(() => this.slide = (this.slide + 1) % this.total, 6000);
                }
            } }"
        x-init="start()"
    >
        @foreach ($slides as $i => $path)
            <img
                src="{{ asset($path) }}"
                alt=""
                class="absolute inset-0 -z-20 h-full w-full object-cover transition-opacity duration-1000 motion-reduce:transition-none {{ $i ? 'opacity-0' : '' }}"
                :class="slide === {{ $i }} ? 'opacity-100' : 'opacity-0'"
            >
        @endforeach
        <div class="absolute inset-0 -z-10 bg-linear-to-b from-slate-950/70 via-slate-950/45 to-slate-950/80"></div>

        <div class="mx-auto max-w-3xl">
            <h1 class="text-balance text-4xl font-bold leading-[1.1] tracking-[-0.025em] sm:text-6xl">
                Cari kost nyaman, kelola sewa tanpa ribet
            </h1>
            <p class="mx-auto mt-5 max-w-xl text-pretty text-base leading-relaxed text-slate-200 sm:text-lg">
                Lihat harga dan ketersediaan kamar langsung dari pengelola, lalu urus tagihan dan laporan kerusakan di satu tempat.
            </p>
        </div>

        @if ($slides->count() > 1)
            <div class="absolute bottom-16 left-1/2 flex -translate-x-1/2 gap-1">
                @foreach ($slides as $i => $path)
                    <button type="button" @click="slide = {{ $i }}; start()" aria-label="Foto {{ $i + 1 }}" class="p-1.5">
                        <span class="block h-1.5 rounded-full bg-white" :class="slide === {{ $i }} ? 'w-6' : 'w-1.5 opacity-50'"></span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Panel Pencarian --}}
    <div class="relative z-10 mx-auto -mt-10 max-w-5xl px-4 sm:px-6">
        <div class="grid gap-4 rounded-3xl border border-white/60 bg-white/85 p-4 shadow-xl shadow-slate-900/10 backdrop-blur-xl md:grid-cols-12 md:items-center md:rounded-full md:pl-4 md:pr-7 dark:border-white/10 dark:bg-slate-900/80">
            <input
                x-model="search"
                type="search"
                aria-label="Cari kost"
                placeholder="Cari nama kost, kota, atau alamat"
                class="w-full rounded-full bg-slate-100 px-5 py-3 text-sm outline-none focus:ring-2 focus:ring-teal-500 md:col-span-5 dark:bg-white/5"
            >
            <div class="flex flex-wrap justify-center gap-1 md:col-span-4">
                @foreach (['all' => 'Semua', 'campur' => 'Campur', 'putri' => 'Putri', 'putra' => 'Putra'] as $val => $label)
                    <button
                        type="button"
                        @click="type = '{{ $val }}'"
                        :aria-pressed="(type === '{{ $val }}').toString()"
                        :class="type === '{{ $val }}' ? 'bg-teal-600 text-white dark:bg-teal-400 dark:text-slate-950' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10'"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition"
                    >{{ $label }}</button>
                @endforeach
            </div>
            <label class="block md:col-span-3">
                <span class="flex justify-between text-xs font-medium text-slate-500 dark:text-slate-400">
                    <span>Harga maksimal</span>
                    <span class="font-semibold tabular-nums text-slate-900 dark:text-white" x-text="formatRp(maxPrice)"></span>
                </span>
                <input x-model.number="maxPrice" type="range" min="500000" :max="priceCeiling" step="100000" class="mt-1 w-full accent-teal-600">
            </label>
        </div>
    </div>

    {{-- Pesan --}}
    @if (session('error') || session('success') || $errors->any())
        <div class="mx-auto mt-6 max-w-6xl space-y-2 px-4 sm:px-6" role="alert">
            @if (session('error') || $errors->any())
                <p class="rounded-2xl bg-rose-50 px-5 py-3 text-sm font-medium text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">{{ session('error') ?? $errors->first() }}</p>
            @endif
            @if (session('success'))
                <p class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success') }}</p>
            @endif
        </div>
    @endif

    {{-- Daftar Properti --}}
    <main class="mx-auto max-w-6xl px-4 pb-24 pt-14 sm:px-6">
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">Pilihan kost</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="filtered.length + ' properti ditemukan'"></p>
            </div>
            <button type="button" x-cloak x-show="search || type !== 'all' || maxPrice < priceCeiling" @click="resetFilter()" class="text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">Hapus filter</button>
        </div>

        <div class="grid gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="prop in filtered" :key="prop.id">
                <article
                    tabindex="0"
                    @click="selectedProperty = prop"
                    @keydown.enter="selectedProperty = prop"
                    class="group flex cursor-pointer flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-slate-900/5 transition-shadow hover:shadow-xl hover:shadow-slate-900/10 focus-visible:outline-2 focus-visible:outline-teal-500 dark:bg-slate-900 dark:ring-white/10"
                >
                    <div class="relative aspect-[4/3] bg-slate-200 dark:bg-slate-800">
                        <template x-if="prop.image">
                            <img :src="prop.image" :alt="'Foto ' + prop.name" loading="lazy" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!prop.image">
                            <p class="flex h-full items-center justify-center text-sm font-medium text-slate-500">Foto belum tersedia</p>
                        </template>
                        <span class="absolute left-3 top-3 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-slate-900 backdrop-blur" x-text="typeLabel(prop.type)"></span>
                        <span
                            class="absolute right-3 top-3 rounded-full px-3 py-1 text-xs font-semibold backdrop-blur"
                            :class="prop.available_count > 0 ? 'bg-teal-600/90 text-white' : 'bg-slate-900/75 text-slate-200'"
                            x-text="prop.available_count > 0 ? prop.available_count + ' kamar kosong' : 'Penuh'"
                        ></span>
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="text-lg font-bold tracking-tight" x-text="prop.name"></h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="prop.address + ', ' + prop.city"></p>
                        <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300" x-text="prop.description"></p>
                        <div class="mt-auto flex items-end justify-between gap-3 pt-5">
                            <p>
                                <span class="block text-lg font-bold tabular-nums" x-text="prop.total_rooms ? formatRp(prop.min_price) : 'Belum ada kamar'"></span>
                                <span class="text-xs text-slate-500 dark:text-slate-400" x-show="prop.total_rooms">per bulan, mulai dari</span>
                            </p>
                            <span class="rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold transition-colors group-hover:bg-teal-600 group-hover:text-white dark:bg-white/10">Lihat kamar</span>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        <div x-cloak x-show="filtered.length === 0" class="rounded-3xl border border-dashed border-slate-300 p-12 text-center dark:border-white/15">
            <p class="font-semibold">Belum ada kost yang cocok</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ubah kata kunci atau naikkan harga maksimal.</p>
            <button type="button" @click="resetFilter()" class="mt-4 rounded-full bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white">Tampilkan semua</button>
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
            class="flex h-full w-full max-w-md flex-col overflow-y-auto border-l border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900"
        >
            <div class="flex items-start justify-between border-b border-zinc-200 pb-4 dark:border-white/10">
                <div>
                    <span class="text-sm font-semibold text-teal-600 dark:text-teal-400" x-text="typeLabel(selectedProperty?.type) + ', ' + selectedProperty?.city"></span>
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
                    <h3 class="mb-2.5 text-sm font-semibold text-zinc-500">Daftar Kamar</h3>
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
                                            class="rounded-full border border-zinc-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10"
                                        >
                                            Detail &amp; Galeri
                                        </a>
                                        <template x-if="room.status === 'available'">
                                            @auth
                                                <button
                                                    type="button"
                                                    @click="openBookingModal(selectedProperty, room)"
                                                    class="rounded-full bg-teal-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-teal-700 active:scale-95 dark:bg-teal-500 dark:text-zinc-950"
                                                >
                                                    Ajukan Sewa
                                                </button>
                                            @else
                                                <a
                                                    href="{{ route('register') }}"
                                                    class="rounded-full bg-teal-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950"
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
                class="w-full max-w-md rounded-3xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-teal-600 dark:text-teal-400" x-text="bookingModal?.propertyName"></p>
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
                        <button type="button" @click="bookingModal = null" class="rounded-full border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Batal</button>
                        <button
                            type="submit"
                            :disabled="submittingBooking"
                            class="rounded-full bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60 dark:bg-teal-500 dark:text-zinc-950"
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
            maxPrice: 0,
            priceCeiling: 3500000,
            isDark: document.documentElement.classList.contains('dark'),
            selectedProperty: null,
            bookingModal: null,
            submittingBooking: false,
            properties: window.kostFlowProperties || [],

            init() {
                const highest = Math.max(0, ...this.properties.map(p => Number(p.min_price)));
                this.priceCeiling = Math.max(3500000, Math.ceil(highest / 500000) * 500000);
                this.maxPrice = this.priceCeiling;
            },

            // Menyamakan variasi penulisan tipe kost dari database
            typeKey(value) {
                const v = String(value || '').toLowerCase();
                if (['putra', 'laki-laki', 'pria', 'male'].includes(v)) return 'putra';
                if (['putri', 'perempuan', 'wanita', 'female'].includes(v)) return 'putri';
                return v;
            },

            typeLabel(value) {
                return { putra: 'Putra', putri: 'Putri', campur: 'Campur' }[this.typeKey(value)] || value || '';
            },

            resetFilter() {
                this.search = '';
                this.type = 'all';
                this.maxPrice = this.priceCeiling;
            },

            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.properties.filter(p => {
                    const matchSearch = !q
                        || p.name.toLowerCase().includes(q)
                        || p.city.toLowerCase().includes(q)
                        || p.address.toLowerCase().includes(q);
                    const matchType = this.type === 'all' || this.typeKey(p.type) === this.type;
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