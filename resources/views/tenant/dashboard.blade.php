<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Penyewa — KostFlow</title>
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
        ::view-transition-old(root), ::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
        ::view-transition-old(root) { z-index: 1; }
        ::view-transition-new(root) { z-index: 9999; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#F6F7F9] text-zinc-900 antialiased transition-colors duration-300 dark:bg-[#0D1017] dark:text-zinc-100">

<div
    x-data="tenantDashboard()"
    @keydown.escape.window="ticketModal = false; payModal = null; cancelModal = false"
    class="min-h-screen"
>
    {{-- Navbar --}}
    <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-xl dark:border-white/10 dark:bg-[#0D1017]/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/kostflow-logo.png') }}?v=2" alt="KostFlow" class="h-8 w-8 object-contain">
                <span class="text-lg font-bold tracking-tight">KostFlow</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="hidden rounded-xl px-3 py-2 text-xs font-medium text-zinc-600 transition hover:bg-zinc-100 sm:inline-block dark:text-zinc-300 dark:hover:bg-white/10">
                    Katalog Kost
                </a>
                <button
                    type="button"
                    @click="toggleTheme($event)"
                    aria-label="Ganti tema"
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-zinc-200 bg-white transition hover:bg-zinc-100 active:scale-95 dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10"
                >
                    <span x-show="!isDark">🌙</span>
                    <span x-show="isDark" x-cloak>☀️</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:text-zinc-200 dark:hover:bg-white/10">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
        {{-- Greeting --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Halo, {{ $user->name }} 👋</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Pantau kamar, upload bukti transfer, cek catatan admin, dan laporkan perbaikan di sini.</p>
            </div>
            @if ($activeLease && $activeLease->status === 'active')
                <button
                    type="button"
                    @click="ticketModal = true"
                    class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 active:scale-[0.98] dark:bg-teal-500 dark:text-zinc-950 dark:hover:bg-teal-400"
                >
                    + Lapor Kerusakan
                </button>
            @endif
        </div>

        {{-- Flash & Validation Errors --}}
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
                <p class="font-semibold">Periksa kembali isian kamu:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! $activeLease)
            <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-white/15 dark:bg-[#141923]">
                <h2 class="text-lg font-bold">Belum ada kamar aktif</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500 dark:text-zinc-400">
                    Jelajahi katalog kost yang tersedia dan pilih kamar yang paling cocok untukmu.
                </p>
                <a href="{{ route('home') }}" class="mt-5 inline-block rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950">
                    Lihat Katalog Kost →
                </a>
            </div>
        @else
            {{-- Kartu Fokus Sewa Aktif / Pending --}}
            <section class="rounded-2xl border border-teal-500/25 bg-linear-to-br from-teal-600 to-emerald-700 p-6 text-white shadow-lg shadow-teal-900/15 dark:from-teal-600/90 dark:to-zinc-900">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide">
                            <span class="h-1.5 w-1.5 rounded-full {{ $activeLease->status === 'active' ? 'bg-emerald-300' : 'bg-amber-300' }}"></span>
                            {{ $activeLease->status === 'active' ? 'Sewa Aktif' : 'Menunggu Pembayaran / Persetujuan' }}
                        </span>
                        <h2 class="mt-3 text-2xl font-extrabold tracking-tight">
                            {{ $activeLease->room->property->name }} — Kamar {{ $activeLease->room->room_number }}
                        </h2>
                        <p class="mt-1 text-sm text-teal-100">
                            {{ $activeLease->room->property->address }} · Lt. {{ $activeLease->room->floor }} ({{ $activeLease->room->size ?? '-' }})
                        </p>
                        @if ($activeLease->status === 'pending' && $activeLease->booking_expires_at)
                            <p class="mt-2 inline-block rounded-lg bg-amber-400/20 px-2.5 py-1 text-xs font-semibold text-amber-100">
                                Batas pengajuan: {{ $activeLease->booking_expires_at->format('d M Y H:i') }} WIB
                            </p>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('rooms.show', $activeLease->room) }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-white/25">
                                Lihat Detail Kamar
                            </a>
                            @if ($activeLease->status === 'pending')
                                <button type="button" @click="cancelModal = true" class="rounded-lg bg-rose-500/80 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-600">
                                    Batalkan Pengajuan
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl bg-white/15 px-4 py-3 text-right backdrop-blur-sm">
                        <p class="text-[11px] font-medium text-teal-100">Sewa per bulan</p>
                        <p class="text-xl font-extrabold tabular-nums">
                            Rp {{ number_format($activeLease->monthly_rent, 0, ',', '.') }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-teal-100">
                            Deposit: Rp {{ number_format($activeLease->deposit_amount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Grid Tagihan & Tiket --}}
            <div class="grid gap-6 lg:grid-cols-12">
                {{-- Daftar Invoice --}}
                <section class="lg:col-span-7">
                    <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                        <h3 class="text-base font-bold">Tagihan Sewa</h3>
                        <div class="mt-4 space-y-3">
                            @forelse ($invoices as $inv)
                                @php
                                    $latestPayment = $inv->payments()->latest('id')->first();
                                    $adminNote = $latestPayment?->gateway_payload['admin_note'] ?? null;
                                    $decision = $latestPayment?->gateway_payload['decision'] ?? null;
                                    $reviewedAt = $latestPayment?->gateway_payload['reviewed_at'] ?? null;
                                    $badge = match ($inv->status) {
                                        'paid' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'Lunas'],
                                        'overdue' => ['bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Terlambat'],
                                        'pending_verification' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'Menunggu Verifikasi'],
                                        'cancelled' => ['bg-zinc-200 text-zinc-600 dark:bg-white/10 dark:text-zinc-400', 'Dibatalkan'],
                                        default => ['bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'Belum Lunas'],
                                    };
                                @endphp
                                <div class="rounded-xl border border-zinc-200/70 p-4 dark:border-white/10 dark:bg-white/2">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-xs font-bold">{{ $inv->invoice_number }}</span>
                                                <span class="rounded-full px-2 py-0.5 text-[10.5px] font-semibold {{ $badge[0] }}">{{ $badge[1] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                                Jatuh tempo: {{ $inv->due_date->format('d M Y') }}
                                                @if ($inv->utility_amount > 0)
                                                    · Utilitas Rp {{ number_format($inv->utility_amount, 0, ',', '.') }}
                                                @endif
                                                @if ($inv->late_fee > 0)
                                                    · Denda Rp {{ number_format($inv->late_fee, 0, ',', '.') }}
                                                @endif
                                            </p>
                                        </div>
                                        <p class="text-base font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                            Rp {{ number_format($inv->total_amount, 0, ',', '.') }}
                                        </p>
                                    </div>

                                    {{-- Catatan Admin (Disetujui / Ditolak) --}}
                                    @if ($adminNote && $decision === 'rejected' && in_array($inv->status, ['unpaid', 'overdue']))
                                        <div class="mt-3 rounded-lg border border-rose-500/30 bg-rose-50 p-3 text-xs text-rose-800 dark:bg-rose-500/10 dark:text-rose-200">
                                            <p class="font-bold">Bukti transfer sebelumnya ditolak admin:</p>
                                            <p class="mt-0.5">{{ $adminNote }}</p>
                                            @if ($reviewedAt)
                                                <p class="mt-1 text-[10.5px] opacity-75">Diperiksa: {{ $reviewedAt }}</p>
                                            @endif
                                        </div>
                                    @elseif ($adminNote && $decision === 'approved' && $inv->status === 'paid')
                                        <div class="mt-3 rounded-lg border border-emerald-500/30 bg-emerald-50 p-3 text-xs text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
                                            <p class="font-bold">Catatan verifikasi admin:</p>
                                            <p class="mt-0.5">{{ $adminNote }}</p>
                                        </div>
                                    @endif

                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3 dark:border-white/10">
                                        <a
                                            href="{{ route('invoices.pdf', $inv) }}"
                                            class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10"
                                        >
                                            Unduh PDF + QR
                                        </a>

                                        @if ($latestPayment && $latestPayment->proof_path)
                                            <a
                                                href="{{ route('payments.proof', $latestPayment) }}"
                                                target="_blank"
                                                class="rounded-lg border border-sky-500/30 bg-sky-50 px-3 py-1.5 text-[11.5px] font-semibold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/15 dark:text-sky-300"
                                            >
                                                Lihat Bukti
                                            </a>
                                        @endif

                                        @if (in_array($inv->status, ['unpaid', 'overdue']))
                                            <button
                                                type="button"
                                                @click="openPayModal('{{ route('invoices.upload-proof', $inv) }}', '{{ route('invoices.pay', $inv) }}', '{{ $inv->invoice_number }}', {{ (int) $inv->total_amount }})"
                                                class="rounded-lg bg-teal-600 px-3 py-1.5 text-[11.5px] font-semibold text-white transition hover:bg-teal-700 active:scale-95 dark:bg-teal-500 dark:text-zinc-950 dark:hover:bg-teal-400"
                                            >
                                                {{ $decision === 'rejected' ? 'Upload Ulang Bukti' : 'Bayar / Upload Bukti' }}
                                            </button>
                                        @elseif ($inv->status === 'pending_verification')
                                            <button
                                                type="button"
                                                @click="openPayModal('{{ route('invoices.upload-proof', $inv) }}', '{{ route('invoices.pay', $inv) }}', '{{ $inv->invoice_number }}', {{ (int) $inv->total_amount }})"
                                                class="rounded-lg border border-amber-500/40 bg-amber-50 px-3 py-1.5 text-[11.5px] font-semibold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300"
                                            >
                                                Ganti Bukti
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">Belum ada tagihan diterbitkan.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- Riwayat Tiket Kerusakan --}}
                <section class="lg:col-span-5">
                    <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                        <h3 class="text-base font-bold">Laporan Kerusakan</h3>
                        <div class="mt-4 space-y-3">
                            @forelse ($tickets as $ticket)
                                @php
                                    $tStatus = match ($ticket->status) {
                                        'resolved', 'closed' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'Selesai'],
                                        'in_progress' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'Diproses'],
                                        default => ['bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'Diajukan'],
                                    };
                                @endphp
                                <div class="rounded-xl border border-zinc-200/70 p-3.5 dark:border-white/10 dark:bg-white/2">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-semibold">{{ $ticket->title }}</p>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $tStatus[0] }}">{{ $tStatus[1] }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $ticket->description }}</p>
                                    <p class="mt-2 text-[11px] font-medium uppercase text-zinc-400">
                                        {{ $ticket->category }} · {{ $ticket->priority }} · {{ $ticket->created_at->diffForHumans() }}
                                    </p>
                                </div>
                            @empty
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">Belum ada laporan kerusakan. Semua aman!</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>
        @endif
    </main>

    {{-- Modal Bayar / Upload Bukti Transfer --}}
    <div
        x-show="payModal !== null"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="payModal = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
    >
        <div
            x-show="payModal !== null"
            class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]"
        >
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <p class="font-mono text-xs font-semibold text-teal-600 dark:text-teal-400" x-text="payModal?.number"></p>
                    <h3 class="text-lg font-bold">Pembayaran Tagihan</h3>
                </div>
                <button type="button" @click="payModal = null" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
            </div>

            {{-- Tab --}}
            <div class="mb-4 grid grid-cols-2 gap-1 rounded-xl bg-zinc-100 p-1 text-xs font-semibold dark:bg-white/5">
                <button
                    type="button"
                    @click="payTab = 'manual'"
                    :class="payTab === 'manual' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'"
                    class="rounded-lg py-2 transition"
                >
                    Upload Bukti Transfer
                </button>
                <button
                    type="button"
                    @click="payTab = 'sandbox'"
                    :class="payTab === 'sandbox' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'"
                    class="rounded-lg py-2 transition"
                >
                    Simulasi Sandbox
                </button>
            </div>

            {{-- Tab 1: Upload Bukti Manual --}}
            <form
                x-show="payTab === 'manual'"
                :action="payModal?.uploadUrl"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-3.5"
                @submit="if (!confirm('Kirim bukti transfer ini untuk diverifikasi admin? Pastikan data dan file sudah benar.')) { $event.preventDefault(); }"
            >
                @csrf
                <div class="rounded-xl bg-zinc-50 p-3 text-xs dark:bg-white/5">
                    <p class="text-zinc-500 dark:text-zinc-400">Nominal tagihan</p>
                    <p class="text-lg font-extrabold tabular-nums text-teal-600 dark:text-teal-400" x-text="'Rp ' + formatRp(payModal?.total || 0)"></p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Bank Pengirim</label>
                        <select name="sender_bank" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-[#0D1017]">
                            <option value="BCA">BCA</option>
                            <option value="BRI">BRI</option>
                            <option value="BNI">BNI</option>
                            <option value="Mandiri">Mandiri</option>
                            <option value="BSI">BSI</option>
                            <option value="SeaBank">SeaBank</option>
                            <option value="Jago">Bank Jago</option>
                            <option value="E-Wallet">E-Wallet / QRIS</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal Transfer</label>
                        <input type="date" name="transfer_date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-white/5">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nama Pemilik Rekening Pengirim</label>
                    <input type="text" name="sender_name" required placeholder="Sesuai buku tabungan / mutasi" value="{{ old('sender_name', $user->name) }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm dark:border-white/10 dark:bg-white/5">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nominal yang Ditransfer (Rp)</label>
                    <input type="number" name="transfer_amount" required min="1000" :value="payModal?.total || 0" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm tabular-nums dark:border-white/10 dark:bg-white/5">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">File Bukti Transfer (JPG/PNG/WEBP/PDF, maks. 4 MB)</label>
                    <input type="file" name="proof_file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-teal-600 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white dark:border-white/10 dark:bg-white/5">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Catatan Tambahan (Opsional)</label>
                    <textarea name="tenant_note" rows="2" placeholder="Contoh: Transfer dari rekening orang tua." class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-white/5"></textarea>
                </div>

                <label class="flex items-start gap-2 rounded-xl border border-zinc-200 p-2.5 text-[11.5px] dark:border-white/10">
                    <input type="checkbox" name="confirm_accuracy" value="1" required class="mt-0.5 accent-teal-600">
                    <span>Saya menyatakan bukti transfer yang diunggah asli dan sesuai dengan data di atas.</span>
                </label>

                <button type="submit" class="w-full rounded-xl bg-teal-600 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700 active:scale-[0.98]">
                    Kirim Bukti untuk Verifikasi
                </button>
            </form>

            {{-- Tab 2: Simulasi Sandbox --}}
            <form x-show="payTab === 'sandbox'" :action="payModal?.sandboxUrl" method="POST" class="space-y-2.5">
                @csrf
                <div class="mb-2 rounded-xl bg-zinc-50 p-3 text-center dark:bg-white/5">
                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Total Pembayaran (Sandbox)</p>
                    <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-teal-600 dark:text-teal-400" x-text="'Rp ' + formatRp(payModal?.total || 0)"></p>
                </div>
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 transition hover:border-teal-500 dark:border-white/10">
                    <span class="text-sm font-semibold">QRIS Instan</span>
                    <input type="radio" name="method" value="qris" checked class="accent-teal-600">
                </label>
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 transition hover:border-teal-500 dark:border-white/10">
                    <span class="text-sm font-semibold">Virtual Account</span>
                    <input type="radio" name="method" value="va" class="accent-teal-600">
                </label>
                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 transition hover:border-teal-500 dark:border-white/10">
                    <span class="text-sm font-semibold">Transfer Bank</span>
                    <input type="radio" name="method" value="transfer" class="accent-teal-600">
                </label>
                <button type="submit" class="mt-2 w-full rounded-xl bg-teal-600 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                    Konfirmasi Bayar (Simulasi)
                </button>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Batalkan Pengajuan Sewa --}}
    @if ($activeLease && $activeLease->status === 'pending')
        <div
            x-show="cancelModal"
            x-cloak
            @click.self="cancelModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]">
                <h3 class="text-lg font-bold">Batalkan Pengajuan Sewa?</h3>
                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                    Pengajuan kamar <strong>{{ $activeLease->room->room_number }}</strong> akan dibatalkan dan kamar kembali tersedia untuk penyewa lain.
                </p>
                <form method="POST" action="{{ route('leases.cancel', $activeLease) }}" class="mt-5 flex justify-end gap-2">
                    @csrf
                    <button type="button" @click="cancelModal = false" class="rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Kembali</button>
                    <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700">Ya, Batalkan</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Lapor Kerusakan --}}
    <div
        x-show="ticketModal"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="ticketModal = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm"
    >
        <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-bold">Lapor Kerusakan Kamar</h3>
                <button type="button" @click="ticketModal = false" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
            </div>

            <form method="POST" action="{{ route('tenant.tickets.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Judul Keluhan</label>
                    <input type="text" name="title" required placeholder="Contoh: Keran kamar mandi bocor" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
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
                    <label class="mb-1 block text-xs font-semibold text-zinc-600 dark:text-zinc-300">Deskripsi Detail</label>
                    <textarea name="description" rows="3" required placeholder="Ceritakan kondisi kerusakannya..." class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="ticketModal = false" class="rounded-xl border border-zinc-200 px-4 py-2 text-xs font-semibold dark:border-white/10">Batal</button>
                    <button type="submit" class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 dark:bg-teal-500 dark:text-zinc-950">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function tenantDashboard() {
        return {
            ticketModal: false,
            cancelModal: false,
            payModal: null,
            payTab: 'manual',
            isDark: document.documentElement.classList.contains('dark'),
            openPayModal(uploadUrl, sandboxUrl, number, total) {
                this.payTab = 'manual';
                this.payModal = { uploadUrl, sandboxUrl, number, total };
            },
            formatRp(num) {
                return Number(num || 0).toLocaleString('id-ID');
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