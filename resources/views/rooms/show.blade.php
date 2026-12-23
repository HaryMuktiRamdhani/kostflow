<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $property->name }} — Kamar {{ $room->room_number }} | KostFlow</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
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
<body class="bg-[#F6F7F9] text-zinc-900 antialiased dark:bg-[#0D1017] dark:text-zinc-100">

<div
    x-data="roomDetail(@js($images))"
    @keydown.escape.window="bookingModal = false; lightboxOpen = false"
    class="min-h-screen"
>
    <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-xl dark:border-white/10 dark:bg-[#0D1017]/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/kostflow-logo.png') }}?v=2" alt="KostFlow" class="h-8 w-8 object-contain">
                <span class="text-lg font-bold tracking-tight">KostFlow</span>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="rounded-xl px-3 py-2 text-xs font-medium text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/10">
                    ← Kembali ke Katalog
                </a>
                @auth
                    <a href="{{ auth()->user()->hasAnyRole(['super_admin', 'owner', 'staff']) ? url('/admin') : route('dashboard') }}" class="rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('error') || session('success'))
            <div class="mb-6 rounded-xl border px-4 py-3 text-sm font-medium {{ session('error') ? 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200' : 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200' }}">
                {{ session('error') ?? session('success') }}
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                <div class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white dark:border-white/10 dark:bg-[#141923]">
                    <div class="relative aspect-video w-full bg-zinc-900">
                        <template x-if="images.length > 0">
                            <img
                                :src="images[activeIndex]"
                                alt="Foto Kamar {{ $room->room_number }}"
                                @click="lightboxOpen = true"
                                class="h-full w-full cursor-zoom-in object-cover transition duration-300"
                            >
                        </template>
                        <template x-if="images.length === 0">
                            <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-teal-700/90 via-zinc-900 to-zinc-950 p-6 text-center text-white">
                                <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider">Kamar {{ $room->room_number }}</span>
                                <p class="mt-3 text-lg font-bold">{{ $property->name }}</p>
                                <p class="mt-1 text-xs text-zinc-300">Belum ada foto galeri. Hubungi pengelola untuk meminta foto terbaru.</p>
                            </div>
                        </template>
                    </div>

                    @if (count($images) > 1)
                        <div class="flex gap-2 overflow-x-auto p-3">
                            <template x-for="(img, idx) in images" :key="idx">
                                <button
                                    type="button"
                                    @click="activeIndex = idx"
                                    :class="activeIndex === idx ? 'ring-2 ring-teal-500 opacity-100' : 'opacity-60 hover:opacity-100'"
                                    class="h-16 w-24 shrink-0 overflow-hidden rounded-lg transition"
                                >
                                    <img :src="img" class="h-full w-full object-cover" alt="">
                                </button>
                            </template>
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-white/10 dark:bg-[#141923]">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-teal-100 px-3 py-1 text-xs font-semibold uppercase text-teal-700 dark:bg-teal-500/20 dark:text-teal-300">
                            {{ $property->type }}
                        </span>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold
                            {{ match($room->status) {
                                'available' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                'booked' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                                'occupied' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                                default => 'bg-zinc-200 text-zinc-700 dark:bg-white/10 dark:text-zinc-300',
                            } }}">
                            {{ match($room->status) {
                                'available' => 'Tersedia Sekarang',
                                'booked' => 'Sedang Dipesan',
                                'occupied' => 'Sudah Terisi',
                                default => 'Dalam Perawatan',
                            } }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        {{ $property->name }} — Kamar {{ $room->room_number }}
                    </h1>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ $property->address }}, {{ $property->city }} · Lantai {{ $room->floor }} · Ukuran {{ $room->size ?? '-' }}
                    </p>

                    @if ($room->notes || $property->description)
                        <div class="mt-5 border-t border-zinc-100 pt-5 dark:border-white/10">
                            <h2 class="text-sm font-bold">Deskripsi</h2>
                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                                {{ $room->notes ?: $property->description }}
                            </p>
                        </div>
                    @endif

                    <div class="mt-5 border-t border-zinc-100 pt-5 dark:border-white/10">
                        <h2 class="text-sm font-bold">Fasilitas Kamar</h2>
                        @if (count($facilities) > 0)
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($facilities as $facility)
                                    <span class="rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs font-medium text-zinc-700 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200">
                                        ✓ {{ $facility }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Fasilitas belum dirinci. Silakan tanya pengelola lewat WhatsApp.</p>
                        @endif
                    </div>

                    @if (count($rules) > 0)
                        <div class="mt-5 border-t border-zinc-100 pt-5 dark:border-white/10">
                            <h2 class="text-sm font-bold">Peraturan Hunian</h2>
                            <ul class="mt-2 space-y-1.5 text-sm text-zinc-600 dark:text-zinc-300">
                                @foreach ($rules as $rule)
                                    <li>• {{ $rule }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

            <aside class="lg:col-span-4">
                <div class="sticky top-24 space-y-4 rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <div>
                        <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Harga sewa</p>
                        <p class="mt-0.5 text-3xl font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                            Rp {{ number_format($room->monthly_price, 0, ',', '.') }}
                            <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">/ bulan</span>
                        </p>
                    </div>

                    <div class="space-y-2 rounded-xl bg-zinc-50 p-3.5 text-xs dark:bg-white/5">
                        <div class="flex justify-between">
                            <span class="text-zinc-500 dark:text-zinc-400">Deposit (jaminan)</span>
                            <span class="font-semibold tabular-nums">Rp {{ number_format($room->deposit_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between border-t border-zinc-200 pt-2 dark:border-white/10">
                            <span class="font-semibold">Total awal masuk</span>
                            <span class="font-bold tabular-nums text-teal-600 dark:text-teal-400">
                                Rp {{ number_format($room->monthly_price + $room->deposit_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if ($room->status === 'available')
                        @auth
                            <button
                                type="button"
                                @click="bookingModal = true"
                                class="w-full rounded-xl bg-teal-600 py-3 text-sm font-semibold text-white transition hover:bg-teal-700 active:scale-[0.98]"
                            >
                                Ajukan Sewa Kamar Ini
                            </button>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="block w-full rounded-xl bg-teal-600 py-3 text-center text-sm font-semibold text-white transition hover:bg-teal-700"
                            >
                                Masuk untuk Ajukan Sewa
                            </a>
                        @endauth
                    @else
                        <button type="button" disabled class="w-full cursor-not-allowed rounded-xl bg-zinc-200 py-3 text-sm font-semibold text-zinc-500 dark:bg-white/10 dark:text-zinc-400">
                            Kamar Tidak Tersedia
                        </button>
                    @endif

                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-emerald-500/40 bg-emerald-50 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25"
                    >
                        Chat WhatsApp Pengelola
                    </a>

                    <p class="text-center text-[11px] text-zinc-400">
                        Konfirmasi booking berlaku 24 jam sebelum pembayaran diverifikasi.
                    </p>
                </div>
            </aside>
        </div>

        @if ($otherRooms->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-lg font-bold">Kamar lain di {{ $property->name }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($otherRooms as $other)
                        <a href="{{ route('rooms.show', $other) }}" class="rounded-2xl border border-zinc-200/80 bg-white p-4 transition hover:border-teal-500/50 dark:border-white/10 dark:bg-[#141923]">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">Kamar {{ $other->room_number }}</span>
                                <span class="text-[11px] font-semibold {{ $other->status === 'available' ? 'text-emerald-600' : 'text-zinc-400' }}">
                                    {{ $other->status === 'available' ? 'Tersedia' : ucfirst($other->status) }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Lt. {{ $other->floor }} · {{ $other->size ?? '-' }}</p>
                            <p class="mt-3 text-sm font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                Rp {{ number_format($other->monthly_price, 0, ',', '.') }}/bln
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    @auth
        <div
            x-show="bookingModal"
            x-cloak
            @click.self="bookingModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold">Konfirmasi Pengajuan Sewa</h3>
                    <button type="button" @click="bookingModal = false" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
                </div>

                <form method="POST" action="{{ route('bookings.store', $room) }}" class="space-y-4">
                    @csrf
                    <div class="rounded-xl bg-zinc-50 p-3.5 text-xs dark:bg-white/5">
                        <p class="font-bold">{{ $property->name }} — Kamar {{ $room->room_number }}</p>
                        <p class="mt-1 text-zinc-500 dark:text-zinc-400">
                            Sewa bulan pertama Rp {{ number_format($room->monthly_price, 0, ',', '.') }} +
                            Deposit Rp {{ number_format($room->deposit_amount, 0, ',', '.') }} =
                            <strong class="text-teal-600 dark:text-teal-400">Rp {{ number_format($room->monthly_price + $room->deposit_amount, 0, ',', '.') }}</strong>
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal Mulai Masuk</label>
                        <input type="date" name="start_date" required min="{{ now()->toDateString() }}" value="{{ old('start_date', now()->toDateString()) }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nomor WhatsApp Aktif</label>
                        <input type="tel" name="whatsapp" required placeholder="081234567890" value="{{ old('whatsapp') }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Catatan untuk Pengelola (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Contoh: Rencana pindahan sore hari..." class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">{{ old('notes') }}</textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="bookingModal = false" class="rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Batal</button>
                        <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-700">
                            Ya, Ajukan Sewa Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    <div
        x-show="lightboxOpen"
        x-cloak
        @click="lightboxOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
    >
        <img :src="images[activeIndex]" class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain" alt="">
    </div>
</div>

<script>
    function roomDetail(images) {
        return {
            images: images || [],
            activeIndex: 0,
            bookingModal: false,
            lightboxOpen: false,
        };
    }
</script>
@livewireScripts
</body>
</html>