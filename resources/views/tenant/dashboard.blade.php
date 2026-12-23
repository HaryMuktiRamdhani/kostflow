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
        [x-cloak] { display: none !important; }
    
        .kf-rise { animation: kf-rise 600ms cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0ms) backwards; }
        .kf-bar-col { transform-origin: bottom; animation: kf-grow 700ms cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0ms) backwards; transition: opacity 200ms; }
        .kf-tap, .kf-lift { transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1); }
        .kf-tap:active { transform: scale(0.96); }
        .kf-lift:hover { transform: translateY(-3px); }
        @keyframes kf-rise { from { opacity: 0; transform: translateY(14px); } }
        @keyframes kf-grow { from { transform: scaleY(0); } }
        @media (prefers-reduced-motion: reduce) {
            .kf-rise, .kf-bar-col { animation: none; }
            .kf-tap, .kf-lift { transition: none; }
        }
    </style>
</head>
<body class="bg-slate-50 text-zinc-900 antialiased transition-colors duration-300 dark:bg-slate-950 dark:text-zinc-100">

<div
    x-data="tenantDashboard()"
    @keydown.escape.window="ticketModal = false; payModal = null; cancelModal = false"
    class="min-h-screen"
>
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl px-4 pb-16 pt-24 sm:px-6 sm:pt-28">
        @php
            $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
            $due = $invoices->whereIn('status', ['unpaid', 'overdue']);
            $next = $due->sortBy('due_date')->first();
            $days = $next ? (int) now()->startOfDay()->diffInDays($next->due_date->copy()->startOfDay(), false) : null;
            $paid = $invoices->where('status', 'paid');
            $openTickets = $tickets->whereNotIn('status', ['resolved', 'closed'])->count();
            $chart = $invoices->where('status', '!=', 'cancelled')->take(6)->reverse()->values();
            $max = max(1, (float) $chart->max('total_amount'));
            $statusMap = [
                'paid' => ['Lunas', 'bg-teal-500', 'bg-teal-500/15 text-teal-700 dark:text-teal-300'],
                'pending_verification' => ['Diverifikasi', 'bg-amber-400', 'bg-amber-500/15 text-amber-700 dark:text-amber-300'],
                'overdue' => ['Terlambat', 'bg-rose-500', 'bg-rose-500/15 text-rose-700 dark:text-rose-300'],
                'unpaid' => ['Belum dibayar', 'bg-sky-500', 'bg-sky-500/15 text-sky-700 dark:text-sky-300'],
                'cancelled' => ['Dibatalkan', 'bg-slate-400', 'bg-slate-500/15 text-slate-600 dark:text-slate-400'],
            ];
            $payCall = fn ($inv) => "openPayModal('" . route('invoices.upload-proof', $inv) . "', '" . route('invoices.pay', $inv) . "', '" . e($inv->invoice_number) . "', " . (int) $inv->total_amount . ')';
            $card = 'rounded-3xl bg-white p-6 ring-1 ring-slate-900/5 dark:bg-slate-900 dark:ring-white/10';
        @endphp

        {{-- Skeleton --}}
        <div x-show="!ready" class="animate-pulse space-y-4 motion-reduce:animate-none" aria-label="Memuat dashboard">
            <div class="h-16 w-2/3 rounded-2xl bg-slate-200 dark:bg-slate-800"></div>
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="h-56 rounded-3xl bg-slate-200 lg:col-span-2 dark:bg-slate-800"></div>
                <div class="h-56 rounded-3xl bg-slate-200 dark:bg-slate-800"></div>
            </div>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @for ($i = 0; $i < 4; $i++)<div class="h-28 rounded-3xl bg-slate-200 dark:bg-slate-800"></div>@endfor
            </div>
            <div class="h-72 rounded-3xl bg-slate-200 dark:bg-slate-800"></div>
        </div>

        <div x-show="ready" x-cloak class="space-y-4">
            <header class="kf-rise flex flex-wrap items-end justify-between gap-4 pb-2">
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Halo, {{ $user->name }}</h1>
                </div>
                @if ($activeLease && $activeLease->status === 'active')
                    <button type="button" @click="ticketModal = true" class="kf-tap rounded-full bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white dark:bg-white dark:text-slate-900">Lapor kerusakan</button>
                @endif
            </header>

            @foreach (['success' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300', 'error' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300'] as $key => $tone)
                @if (session($key))<p role="alert" class="rounded-2xl px-5 py-3 text-sm font-medium {{ $tone }}">{{ session($key) }}</p>@endif
            @endforeach
            @if ($errors->any())
                <div role="alert" class="rounded-2xl bg-rose-500/10 px-5 py-3 text-sm text-rose-700 dark:text-rose-300">
                    <p class="font-semibold">Periksa kembali isian kamu:</p>
                    @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
                </div>
            @endif

            @if (! $activeLease)
                <div class="kf-rise {{ $card }} py-16 text-center">
                    <h2 class="text-2xl font-bold tracking-tight">Belum ada kamar aktif</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Pilih kamar di katalog untuk mulai menyewa.</p>
                    <a href="{{ route('home') }}" class="kf-tap mt-6 inline-block rounded-full bg-teal-600 px-6 py-3 text-sm font-semibold text-white">Lihat katalog kost</a>
                </div>
            @else
                <div class="grid gap-4 lg:grid-cols-3">
                    {{-- Fokus tagihan --}}
                    <section class="kf-rise relative overflow-hidden rounded-3xl bg-linear-to-br p-6 text-white sm:p-8 lg:col-span-2 {{ $next && $days < 0 ? 'from-rose-700 to-slate-900' : 'from-teal-700 to-slate-900' }}" style="--d: 60ms">
                        @if ($next)
                            <p class="text-sm font-medium text-white/80">
                                {{ $days < 0 ? 'Terlambat ' . abs($days) . ' hari' : ($days === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo ' . $days . ' hari lagi') }}
                            </p>
                            <p class="mt-3 text-4xl font-bold tracking-tight tabular-nums sm:text-5xl" data-count="{{ (int) $next->total_amount }}" data-rp>{{ $rp($next->total_amount) }}</p>
                            <p class="mt-2 text-sm text-white/70">{{ $next->invoice_number }}, batas {{ $next->due_date->locale('id')->translatedFormat('d F Y') }}</p>
                            <button type="button" @click="{{ $payCall($next) }}" class="kf-tap mt-6 rounded-full bg-white px-6 py-3 text-sm font-bold text-slate-900">Bayar sekarang</button>
                        @else
                            <p class="text-sm font-medium text-white/80">Status pembayaran</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">
                                {{ $invoices->contains('status', 'pending_verification') ? 'Bukti sedang diverifikasi' : ($invoices->isEmpty() ? 'Belum ada tagihan' : 'Semua tagihan lunas') }}
                            </p>
                            <p class="mt-2 text-sm text-white/70">Tidak ada yang perlu dibayar saat ini.</p>
                        @endif
                    </section>

                    {{-- Kamar --}}
                    <section class="kf-rise flex flex-col {{ $card }}" style="--d: 120ms">
                        <span class="w-max rounded-full bg-teal-500/15 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300">{{ $activeLease->status === 'active' ? 'Sewa aktif' : 'Menunggu persetujuan' }}</span>
                        <h2 class="mt-4 text-xl font-bold tracking-tight">Kamar {{ $activeLease->room->room_number }}</h2>
                        <p class="text-sm font-semibold">{{ $activeLease->room->property->name }}</p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $activeLease->room->property->address }}, lantai {{ $activeLease->room->floor }}, {{ $activeLease->room->size ?? '-' }}</p>
                        <dl class="mt-4 space-y-1.5 text-sm tabular-nums">
                            <div class="flex justify-between"><dt class="text-slate-500">Sewa per bulan</dt><dd class="font-semibold">{{ $rp($activeLease->monthly_rent) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Deposit</dt><dd class="font-semibold">{{ $rp($activeLease->deposit_amount) }}</dd></div>
                        </dl>
                        @if ($activeLease->status === 'pending' && $activeLease->booking_expires_at)
                            <p class="mt-3 text-sm font-medium text-amber-600">Batas pengajuan {{ $activeLease->booking_expires_at->format('d M Y H:i') }} WIB</p>
                        @endif
                        <div class="mt-auto flex flex-wrap gap-2 pt-5">
                            <a href="{{ route('rooms.show', $activeLease->room) }}" class="kf-tap rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold dark:bg-white/10">Detail kamar</a>
                            @if ($activeLease->status === 'pending')
                                <button type="button" @click="cancelModal = true" class="kf-tap rounded-full px-4 py-2 text-sm font-semibold text-rose-600">Batalkan pengajuan</button>
                            @endif
                        </div>
                    </section>
                </div>

                {{-- Ringkasan --}}
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ([
                        ['Belum dibayar', (int) $due->sum('total_amount'), true, $due->count() . ' tagihan'],
                        ['Sedang diverifikasi', (int) $invoices->where('status', 'pending_verification')->sum('total_amount'), true, $invoices->where('status', 'pending_verification')->count() . ' tagihan'],
                        ['Sudah dibayar', (int) $paid->sum('total_amount'), true, $paid->count() . ' tagihan di kontrak ini'],
                        ['Laporan aktif', $openTickets, false, 'dari ' . $tickets->count() . ' laporan'],
                    ] as $i => [$label, $value, $isMoney, $note])
                        <div class="kf-rise kf-lift rounded-3xl bg-white p-5 ring-1 ring-slate-900/5 dark:bg-slate-900 dark:ring-white/10" style="--d: {{ 180 + $i * 60 }}ms">
                            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-xl font-bold tracking-tight tabular-nums sm:text-2xl" data-count="{{ $value }}" @if ($isMoney) data-rp @endif>{{ $isMoney ? $rp($value) : $value }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $note }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Grafik --}}
                @if ($chart->isNotEmpty())
                    <section class="kf-rise {{ $card }}" style="--d: 420ms" x-data="{ pick: {{ $chart->count() - 1 }} }">
                        <h2 class="text-lg font-bold tracking-tight">Riwayat tagihan</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Sentuh batang untuk melihat rincian.</p>
                        <div class="mt-5 flex h-40 items-end gap-3">
                            @foreach ($chart as $i => $inv)
                                <button type="button" @mouseenter="pick = {{ $i }}" @focus="pick = {{ $i }}" @click="pick = {{ $i }}" class="flex h-full flex-1 flex-col justify-end gap-2" aria-label="{{ $inv->invoice_number }}, {{ $rp($inv->total_amount) }}">
                                    <span class="kf-bar-col mx-auto block w-full max-w-14 rounded-xl {{ $statusMap[$inv->status][1] ?? 'bg-slate-400' }}" style="height: {{ max(6, round($inv->total_amount / $max * 80)) }}%; --d: {{ 500 + $i * 70 }}ms" :class="pick === {{ $i }} ? 'opacity-100' : 'opacity-40'"></span>
                                    <span class="text-xs text-slate-500">{{ \Carbon\Carbon::create($inv->period_year, $inv->period_month, 1)->locale('id')->translatedFormat('M') }}</span>
                                </button>
                            @endforeach
                        </div>
                        @foreach ($chart as $i => $inv)
                            <p x-show="pick === {{ $i }}" class="mt-4 text-sm"><span class="font-bold tabular-nums">{{ $rp($inv->total_amount) }}</span> <span class="text-slate-500">{{ $inv->invoice_number }}, {{ $statusMap[$inv->status][0] ?? $inv->status }}</span></p>
                        @endforeach
                    </section>
                @endif

                <div class="grid gap-4 lg:grid-cols-5">
                    {{-- Tagihan --}}
                    <section class="kf-rise {{ $card }} lg:col-span-3" style="--d: 480ms">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-bold tracking-tight">Tagihan sewa</h2>
                            @if (Route::has('tenant.invoices'))<a href="{{ route('tenant.invoices') }}" class="text-sm font-semibold text-teal-600">Lihat semua</a>@endif
                        </div>
                        <div class="mt-4 flex flex-wrap gap-1">
                            @foreach (['all' => 'Semua', 'due' => 'Belum dibayar', 'pending_verification' => 'Diverifikasi', 'paid' => 'Lunas'] as $key => $label)
                                <button type="button" @click="invFilter = '{{ $key }}'" :class="invFilter === '{{ $key }}' ? 'bg-teal-600 text-white' : 'bg-slate-100 dark:bg-white/5'" class="kf-tap rounded-full px-3.5 py-1.5 text-xs font-semibold">{{ $label }}</button>
                            @endforeach
                        </div>
                        <div class="mt-4 divide-y divide-slate-500/15">
                            @forelse ($invoices as $inv)
                                @php
                                    $payment = $inv->payments->sortByDesc('id')->first();
                                    $note = $payment?->gateway_payload['admin_note'] ?? null;
                                    $rejected = ($payment?->gateway_payload['decision'] ?? null) === 'rejected' && in_array($inv->status, ['unpaid', 'overdue']);
                                    $group = in_array($inv->status, ['unpaid', 'overdue']) ? 'due' : $inv->status;
                                    [$label, , $tone] = $statusMap[$inv->status] ?? $statusMap['unpaid'];
                                @endphp
                                <div x-data="{ open: {{ $rejected ? 'true' : 'false' }} }" x-show="invFilter === 'all' || invFilter === '{{ $group }}'">
                                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="flex w-full items-center justify-between gap-3 py-4 text-left">
                                        <span>
                                            <span class="block text-sm font-semibold">{{ \Carbon\Carbon::create($inv->period_year, $inv->period_month, 1)->locale('id')->translatedFormat('F Y') }}</span>
                                            <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tone }}">{{ $label }}</span>
                                        </span>
                                        <span class="flex items-center gap-3">
                                            <span class="font-bold tabular-nums">{{ $rp($inv->total_amount) }}</span>
                                            <span class="text-slate-400 transition-transform" :class="open && 'rotate-90'">&rsaquo;</span>
                                        </span>
                                    </button>
                                    <div x-show="open" x-cloak x-transition class="pb-4 text-sm">
                                        <p class="text-slate-500">{{ $inv->invoice_number }}, jatuh tempo {{ $inv->due_date->format('d M Y') }}</p>
                                        @if ($inv->utility_amount > 0)<p class="text-slate-500">Utilitas {{ $rp($inv->utility_amount) }}</p>@endif
                                        @if ($inv->late_fee > 0)<p class="text-slate-500">Denda {{ $rp($inv->late_fee) }}</p>@endif
                                        @if ($note && ($rejected || $inv->status === 'paid'))
                                            <p class="mt-2 rounded-2xl px-4 py-3 {{ $rejected ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300' : 'bg-teal-500/10 text-teal-700 dark:text-teal-300' }}"><strong>{{ $rejected ? 'Bukti ditolak:' : 'Catatan admin:' }}</strong> {{ $note }}</p>
                                        @endif
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('invoices.pdf', $inv) }}" class="kf-tap rounded-full bg-slate-100 px-4 py-2 font-semibold dark:bg-white/10">Unduh PDF</a>
                                            @if ($payment && $payment->proof_path)<a href="{{ route('payments.proof', $payment) }}" target="_blank" class="kf-tap rounded-full bg-slate-100 px-4 py-2 font-semibold dark:bg-white/10">Lihat bukti</a>@endif
                                            @if (in_array($inv->status, ['unpaid', 'overdue', 'pending_verification']))
                                                <button type="button" @click="{{ $payCall($inv) }}" class="kf-tap rounded-full bg-teal-600 px-4 py-2 font-semibold text-white">{{ $inv->status === 'pending_verification' ? 'Ganti bukti' : ($rejected ? 'Unggah ulang' : 'Bayar') }}</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-6 text-sm text-slate-500">Belum ada tagihan diterbitkan.</p>
                            @endforelse
                        </div>
                    </section>

                    {{-- Laporan --}}
                    <section class="kf-rise {{ $card }} lg:col-span-2" style="--d: 540ms">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-bold tracking-tight">Laporan kerusakan</h2>
                            @if (Route::has('tenant.tickets'))<a href="{{ route('tenant.tickets') }}" class="text-sm font-semibold text-teal-600">Lihat semua</a>@endif
                        </div>
                        <div class="mt-4 space-y-4">
                            @forelse ($tickets->take(5) as $ticket)
                                @php
                                    $step = match ($ticket->status) { 'resolved', 'closed' => 3, 'in_progress' => 2, default => 1 };
                                    $priority = ['low' => 'Rendah', 'medium' => 'Sedang', 'urgent' => 'Darurat'][$ticket->priority] ?? $ticket->priority;
                                @endphp
                                <article class="rounded-2xl bg-slate-50 p-4 dark:bg-white/5">
                                    <h3 class="text-sm font-semibold">{{ $ticket->title }}</h3>
                                    <p class="mt-1 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">{{ $ticket->description }}</p>
                                    <div class="mt-3 grid grid-cols-3 gap-1.5 text-xs">
                                        @foreach (['Diajukan', 'Diproses', 'Selesai'] as $n => $name)
                                            <div class="{{ $n < $step ? 'font-semibold text-teal-600 dark:text-teal-300' : 'text-slate-400' }}">
                                                <span class="mb-1 block h-1 rounded-full {{ $n < $step ? 'bg-teal-500' : 'bg-slate-500/20' }}"></span>{{ $name }}
                                            </div>
                                        @endforeach
                                    </div>
                                    <p class="mt-3 text-xs text-slate-500">{{ ucfirst($ticket->category) }}, prioritas {{ strtolower($priority) }}, {{ $ticket->created_at->locale('id')->diffForHumans() }}</p>
                                </article>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada laporan kerusakan.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
            @endif
        </div>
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
            class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900"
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
                        <select name="sender_bank" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs dark:border-white/10 dark:bg-slate-950">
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
            <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900">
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
        <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900">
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
                        <select name="category" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-slate-950">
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
                        <select name="priority" required class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-slate-950">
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
            ready: false,
            invFilter: 'all',
            init() {
                setTimeout(() => {
                    this.ready = true;
                    this.$nextTick(() => this.countUp());
                }, 450);
            },

            // Angka naik dari nol; nilai akhir sudah dirender server
            countUp() {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                this.$root.querySelectorAll('[data-count]').forEach((el) => {
                    const target = Number(el.dataset.count);
                    const prefix = el.hasAttribute('data-rp') ? 'Rp ' : '';
                    const start = performance.now();
                    const tick = (now) => {
                        const p = Math.min((now - start) / 1100, 1);
                        el.textContent = prefix + this.formatRp(Math.round(target * (1 - (1 - p) ** 3)));
                        if (p < 1) requestAnimationFrame(tick);
                    };
                    el.textContent = prefix + '0';
                    requestAnimationFrame(tick);
                });
            },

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