<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Kerusakan — KostFlow</title>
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
        ::view-transition-old(root), ::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
        ::view-transition-old(root) { z-index: 1; }
        ::view-transition-new(root) { z-index: 9999; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F6F7F9] text-zinc-900 antialiased transition-colors duration-300 dark:bg-[#0D1017] dark:text-zinc-100">

<div
    x-data="tenantTicketsPage()"
    @keydown.escape.window="ticketModal = false"
    class="min-h-screen"
>
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl space-y-6 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Perawatan Kamar</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Laporan Kerusakan</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    @if ($activeLease && $activeLease->status === 'active')
                        Laporkan kendala fasilitas di <strong class="text-zinc-800 dark:text-zinc-200">{{ $activeLease->room->property->name }} — Kamar {{ $activeLease->room->room_number }}</strong> dan pantau progresnya.
                    @else
                        Pantau seluruh riwayat laporan perbaikan kamar kamu di satu tempat.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dashboard') }}" class="rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10">
                    ← Dashboard
                </a>
                @if ($activeLease && $activeLease->status === 'active')
                    <button
                        type="button"
                        @click="ticketModal = true"
                        class="rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-teal-700 active:scale-95 dark:bg-teal-500 dark:text-zinc-950"
                    >
                        + Buat Laporan Baru
                    </button>
                @endif
            </div>
        </div>

        {{-- Flash & Validation --}}
        @if (session('success'))
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:bg-rose-500/15 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-500/15 dark:text-rose-200">
                <p class="font-semibold">Periksa kembali laporan kamu:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 4 KPI Ringkasan --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Total Laporan</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Menunggu Penanganan</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-sky-600 dark:text-sky-400">{{ $summary['open'] }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Sedang Diproses</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-600 dark:text-amber-400">{{ $summary['in_progress'] }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Selesai Diperbaiki</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $summary['resolved'] }}</p>
            </div>
        </div>

        {{-- Filter Status --}}
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'all' => 'Semua',
                'open' => 'Diajukan',
                'in_progress' => 'Diproses',
                'resolved' => 'Selesai',
            ] as $val => $label)
                <button
                    type="button"
                    @click="statusFilter = '{{ $val }}'"
                    :class="statusFilter === '{{ $val }}'
                        ? 'bg-teal-600 text-white dark:bg-teal-500 dark:text-zinc-950'
                        : 'border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-100 dark:border-white/10 dark:bg-[#141923] dark:text-zinc-300 dark:hover:bg-white/10'"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition active:scale-95"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Daftar Tiket --}}
        <div class="space-y-3">
            @forelse ($tickets as $ticket)
                @php
                    $normalizedStatus = in_array($ticket->status, ['resolved', 'closed']) ? 'resolved' : $ticket->status;
                    $tStatus = match ($normalizedStatus) {
                        'resolved' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'Selesai'],
                        'in_progress' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'Sedang Diproses'],
                        default => ['bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'Diajukan'],
                    };
                    $pBadge = match ($ticket->priority) {
                        'urgent' => ['bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Darurat'],
                        'medium' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'Sedang'],
                        default => ['bg-zinc-100 text-zinc-600 dark:bg-white/10 dark:text-zinc-300', 'Rendah'],
                    };
                @endphp
                <article
                    x-show="statusFilter === 'all' || statusFilter === '{{ $normalizedStatus }}'"
                    x-transition.opacity.duration.150ms
                    class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold">{{ $ticket->title }}</h2>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $tStatus[0] }}">{{ $tStatus[1] }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $pBadge[0] }}">{{ $pBadge[1] }}</span>
                            </div>
                            <p class="text-xs text-zinc-400">
                                {{ $ticket->room?->property?->name ?? '-' }} · Kamar {{ $ticket->room?->room_number ?? '-' }} ·
                                Kategori: <span class="uppercase font-semibold">{{ $ticket->category }}</span> ·
                                {{ $ticket->created_at->diffForHumans() }}
                            </p>
                        </div>
                        @if ((int) ($ticket->repair_cost ?? 0) > 0)
                            <span class="rounded-xl bg-zinc-100 px-3 py-1.5 text-xs font-bold tabular-nums dark:bg-white/5">
                                Biaya: Rp {{ number_format($ticket->repair_cost, 0, ',', '.') }}
                            </span>
                        @endif
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $ticket->description }}</p>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-white/15 dark:bg-[#141923]">
                    <h2 class="text-base font-bold">Belum ada laporan kerusakan</h2>
                    <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500 dark:text-zinc-400">
                        @if ($activeLease && $activeLease->status === 'active')
                            Semua fasilitas terlihat aman. Klik tombol Buat Laporan Baru jika ada kendala di kamarmu.
                        @else
                            Fitur laporan kerusakan aktif setelah kontrak sewa kamar kamu disetujui pengelola.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>
    </main>

    {{-- Modal Buat Laporan Kerusakan --}}
    @if ($activeLease && $activeLease->status === 'active')
        <div
            x-show="ticketModal"
            x-cloak
            x-transition.opacity.duration.200ms
            @click.self="ticketModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-bold">Buat Laporan Kerusakan</h3>
                    <button type="button" @click="ticketModal = false" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
                </div>

                <form
                    method="POST"
                    action="{{ route('tenant.tickets.store') }}"
                    class="space-y-4"
                    @submit="if (!confirm('Kirim laporan kerusakan ini ke pengelola?')) { $event.preventDefault(); }"
                >
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Judul Keluhan</label>
                        <input type="text" name="title" required minlength="5" maxlength="120" value="{{ old('title') }}" placeholder="Contoh: Keran kamar mandi bocor" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Kategori</label>
                            <select name="category" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-[#0D1017]">
                                <option value="listrik">Listrik</option>
                                <option value="air">Air</option>
                                <option value="ac">AC</option>
                                <option value="wifi">WiFi</option>
                                <option value="kebersihan">Kebersihan</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Prioritas</label>
                            <select name="priority" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-[#0D1017]">
                                <option value="low">Rendah</option>
                                <option value="medium" selected>Sedang</option>
                                <option value="urgent">Darurat</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Deskripsi Detail (min. 10 karakter)</label>
                        <textarea name="description" rows="4" required minlength="10" maxlength="1000" placeholder="Jelaskan lokasi, kondisi kerusakan, dan sejak kapan terjadi..." class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">{{ old('description') }}</textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="ticketModal = false" class="rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Batal</button>
                        <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950">Kirim Laporan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
    function tenantTicketsPage() {
        return {
            statusFilter: 'all',
            ticketModal: {{ $errors->any() ? 'true' : 'false' }},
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