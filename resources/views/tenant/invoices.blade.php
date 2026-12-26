<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tagihan &amp; Pembayaran — KostFlow</title>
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
    x-data="tenantInvoicesPage()"
    @keydown.escape.window="payModal = null"
    class="min-h-screen"
>
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl space-y-6 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Keuangan Penyewa</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Tagihan &amp; Pembayaran</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    @if ($activeLease)
                        Unit aktif: <strong class="text-zinc-800 dark:text-zinc-200">{{ $activeLease->room->property->name }} — Kamar {{ $activeLease->room->room_number }}</strong>
                    @else
                        Pantau seluruh invoice sewa, upload bukti transfer, dan unduh kwitansi PDF resmi.
                    @endif
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10">
                ← Kembali ke Dashboard
            </a>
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
                <p class="font-semibold">Periksa kembali data pembayaran:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 3 KPI Ringkasan --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Perlu Dibayar / Terlambat</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-rose-600 dark:text-rose-400">
                    Rp {{ number_format($summary['unpaid_overdue'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-zinc-400">{{ $summary['unpaid_count'] }} tagihan aktif</p>
            </div>

            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Menunggu Verifikasi</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-600 dark:text-amber-400">
                    Rp {{ number_format($summary['pending_verification'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-zinc-400">{{ $summary['pending_count'] }} bukti sedang dicek admin</p>
            </div>

            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Total Sudah Lunas</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($summary['paid'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-zinc-400">{{ $summary['paid_count'] }} kwitansi tersedia</p>
            </div>
        </div>

        {{-- Filter Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'all' => 'Semua',
                'unpaid' => 'Belum Lunas',
                'overdue' => 'Terlambat',
                'pending_verification' => 'Verifikasi',
                'paid' => 'Lunas',
                'cancelled' => 'Dibatalkan',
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

        {{-- Daftar Tagihan --}}
        @if (! $activeLease)
            <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-white/15 dark:bg-[#141923]">
                <h2 class="text-lg font-bold">Belum ada tagihan</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500 dark:text-zinc-400">
                    Tagihan akan muncul otomatis setelah kamu mengajukan sewa kamar dari katalog.
                </p>
                <a href="{{ route('home') }}" class="mt-5 inline-block rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">
                    Jelajahi Katalog Kost →
                </a>
            </div>
        @else
            <div class="space-y-4">
                @forelse ($invoices as $inv)
                    @php
                        $latestPayment = $inv->payments->sortByDesc('id')->first();
                        $adminNote = $latestPayment?->gateway_payload['admin_note'] ?? null;
                        $decision = $latestPayment?->gateway_payload['decision'] ?? null;
                        $reviewedAt = $latestPayment?->gateway_payload['reviewed_at'] ?? null;
                        $reviewedBy = $latestPayment?->gateway_payload['reviewed_by'] ?? null;
                        $badge = match ($inv->status) {
                            'paid' => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300', 'Lunas'],
                            'overdue' => ['bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300', 'Terlambat'],
                            'pending_verification' => ['bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300', 'Menunggu Verifikasi'],
                            'cancelled' => ['bg-zinc-200 text-zinc-600 dark:bg-white/10 dark:text-zinc-400', 'Dibatalkan'],
                            default => ['bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300', 'Belum Lunas'],
                        };
                    @endphp
                    <article
                        x-show="statusFilter === 'all' || statusFilter === '{{ $inv->status }}'"
                        x-transition.opacity.duration.150ms
                        class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-bold">{{ $inv->invoice_number }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badge[0] }}">{{ $badge[1] }}</span>
                                    <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-white/5 dark:text-zinc-300">
                                        Periode {{ sprintf('%02d/%04d', $inv->period_month, $inv->period_year) }}
                                    </span>
                                </div>
                                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                                    Jatuh tempo: <strong>{{ $inv->due_date->format('d M Y') }}</strong>
                                    @if ($inv->paid_at)
                                        · Lunas: <strong class="text-emerald-600 dark:text-emerald-400">{{ $inv->paid_at->format('d M Y H:i') }}</strong>
                                    @endif
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-zinc-400">Total Tagihan</p>
                                <p class="text-xl font-extrabold tabular-nums text-teal-600 dark:text-teal-400">
                                    Rp {{ number_format($inv->total_amount, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        {{-- Rincian Nominal --}}
                        <div class="mt-4 grid grid-cols-2 gap-2 rounded-xl bg-zinc-50 p-3 text-xs sm:grid-cols-4 dark:bg-white/5">
                            <div>
                                <span class="block text-zinc-400">Sewa Pokok</span>
                                <span class="font-semibold tabular-nums">Rp {{ number_format($inv->base_amount, 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="block text-zinc-400">Utilitas</span>
                                <span class="font-semibold tabular-nums">Rp {{ number_format($inv->utility_amount, 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="block text-zinc-400">Denda</span>
                                <span class="font-semibold tabular-nums {{ $inv->late_fee > 0 ? 'text-rose-500' : '' }}">Rp {{ number_format($inv->late_fee, 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="block text-zinc-400">Diskon</span>
                                <span class="font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">- Rp {{ number_format($inv->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        {{-- Catatan Admin --}}
                        @if ($adminNote && $decision === 'rejected' && in_array($inv->status, ['unpaid', 'overdue']))
                            <div class="mt-3 rounded-xl border border-rose-500/30 bg-rose-50 p-3.5 text-xs text-rose-800 dark:bg-rose-500/10 dark:text-rose-200">
                                <p class="font-bold">Bukti transfer sebelumnya ditolak admin:</p>
                                <p class="mt-1">{{ $adminNote }}</p>
                                <p class="mt-1 text-[10.5px] opacity-75">
                                    {{ $reviewedBy ? 'Oleh '.$reviewedBy.' · ' : '' }}{{ $reviewedAt }}
                                </p>
                            </div>
                        @elseif ($adminNote && $decision === 'approved' && $inv->status === 'paid')
                            <div class="mt-3 rounded-xl border border-emerald-500/30 bg-emerald-50 p-3.5 text-xs text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
                                <p class="font-bold">Catatan verifikasi admin:</p>
                                <p class="mt-1">{{ $adminNote }}</p>
                            </div>
                        @endif

                        {{-- Tombol Aksi --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3.5 dark:border-white/10">
                            <a
                                href="{{ route('invoices.pdf', $inv) }}"
                                class="rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10"
                            >
                                Unduh PDF + QR
                            </a>

                            @if ($latestPayment && $latestPayment->proof_path)
                                <a
                                    href="{{ route('payments.proof', $latestPayment) }}"
                                    target="_blank"
                                    class="rounded-xl border border-sky-500/30 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-500/15 dark:text-sky-300"
                                >
                                    Lihat Bukti Transfer
                                </a>
                            @endif

                            @if (in_array($inv->status, ['unpaid', 'overdue']))
                                <button
                                    type="button"
                                    @click="openPayModal('{{ route('invoices.upload-proof', $inv) }}', '{{ route('invoices.pay', $inv) }}', '{{ $inv->invoice_number }}', {{ (int) $inv->total_amount }})"
                                    class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-700 active:scale-95 dark:bg-teal-500 dark:text-zinc-950"
                                >
                                    {{ $decision === 'rejected' ? 'Upload Ulang Bukti' : 'Bayar / Upload Bukti' }}
                                </button>
                            @elseif ($inv->status === 'pending_verification')
                                <button
                                    type="button"
                                    @click="openPayModal('{{ route('invoices.upload-proof', $inv) }}', '{{ route('invoices.pay', $inv) }}', '{{ $inv->invoice_number }}', {{ (int) $inv->total_amount }})"
                                    class="rounded-xl border border-amber-500/40 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-500/15 dark:text-amber-300"
                                >
                                    Ganti Bukti Transfer
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-10 text-center text-sm text-zinc-500 dark:border-white/15 dark:bg-[#141923]">
                        Belum ada invoice yang diterbitkan.
                    </div>
                @endforelse
            </div>
        @endif
    </main>

    {{-- Modal Pembayaran / Upload Bukti --}}
    <div
        x-show="payModal !== null"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="payModal = null"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
    >
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#141923]">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <p class="font-mono text-xs font-semibold text-teal-600 dark:text-teal-400" x-text="payModal?.number"></p>
                    <h3 class="text-lg font-bold">Pembayaran Tagihan</h3>
                </div>
                <button type="button" @click="payModal = null" class="rounded-lg px-2 py-1 text-zinc-400 hover:bg-zinc-100 dark:hover:bg-white/10">✕</button>
            </div>

            <div class="mb-4 grid @env('local') grid-cols-2 @else grid-cols-1 @endenv gap-1 rounded-xl bg-zinc-100 p-1 text-xs font-semibold dark:bg-white/5">
                <button type="button" @click="payTab = 'manual'" :class="payTab === 'manual' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'" class="rounded-lg py-2 transition">
                    Upload Bukti Transfer
                </button>
                @env('local')
                    <button type="button" @click="payTab = 'sandbox'" :class="payTab === 'sandbox' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'" class="rounded-lg py-2 transition">
                        Simulasi Sandbox
                    </button>
                @endenv
            </div>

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
                        <input type="date" name="transfer_date" required max="{{ now('Asia/Jakarta')->toDateString() }}" value="{{ now('Asia/Jakarta')->toDateString() }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-white/5">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Nama Pemilik Rekening Pengirim</label>
                    <input type="text" name="sender_name" required minlength="3" placeholder="Sesuai buku tabungan / mutasi" value="{{ old('sender_name', $user->name) }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm dark:border-white/10 dark:bg-white/5">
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
                    <textarea name="tenant_note" rows="2" maxlength="400" placeholder="Contoh: Transfer dari rekening orang tua." class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-white/5"></textarea>
                </div>

                <label class="flex items-start gap-2 rounded-xl border border-zinc-200 p-2.5 text-[11.5px] dark:border-white/10">
                    <input type="checkbox" name="confirm_accuracy" value="1" required class="mt-0.5 accent-teal-600">
                    <span>Saya menyatakan bukti transfer yang diunggah asli dan sesuai dengan data di atas.</span>
                </label>

                <button type="submit" class="w-full rounded-xl bg-teal-600 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700">
                    Kirim Bukti untuk Verifikasi
                </button>
            </form>

            @env('local')
                <form x-show="payTab === 'sandbox'" :action="payModal?.sandboxUrl" method="POST" class="space-y-2.5">
                    @csrf
                    <div class="mb-2 rounded-xl bg-zinc-50 p-3 text-center dark:bg-white/5">
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Total Pembayaran (Sandbox)</p>
                        <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-teal-600 dark:text-teal-400" x-text="'Rp ' + formatRp(payModal?.total || 0)"></p>
                    </div>
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-white/10">
                        <span class="text-sm font-semibold">QRIS Instan</span>
                        <input type="radio" name="method" value="qris" checked class="accent-teal-600">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-white/10">
                        <span class="text-sm font-semibold">Virtual Account</span>
                        <input type="radio" name="method" value="va" class="accent-teal-600">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-zinc-200 p-3 dark:border-white/10">
                        <span class="text-sm font-semibold">Transfer Bank</span>
                        <input type="radio" name="method" value="transfer" class="accent-teal-600">
                    </label>
                    <button type="submit" class="mt-2 w-full rounded-xl bg-teal-600 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">
                        Konfirmasi Bayar (Simulasi)
                    </button>
                </form>
            @endenv
        </div>
    </div>
</div>

<script>
    function tenantInvoicesPage() {
        return {
            statusFilter: 'all',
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