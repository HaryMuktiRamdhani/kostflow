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

    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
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
    
        .db-card { position: relative; isolation: isolate; transition: transform 350ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 350ms; }
        .db-card::after { content: ''; position: absolute; inset: 0; z-index: -1; border-radius: inherit; opacity: 0; transition: opacity 300ms;
            background: radial-gradient(16rem circle at var(--x, 50%) var(--y, 0%), rgb(45 212 191 / 0.14), transparent 70%); pointer-events: none; }
        @media (hover: hover) {
            .db-card:hover { transform: translateY(-3px); box-shadow: 0 20px 40px -24px rgb(2 6 23 / 0.6); }
            .db-card:hover::after { opacity: 1; }
        }
        .db-ring { transition: stroke-dashoffset 1.4s cubic-bezier(0.22, 1, 0.36, 1); }
        .db-slider { width: calc((100% - 0.5rem) / 3); transition: transform 420ms cubic-bezier(0.22, 1, 0.36, 1); }
        @media (prefers-reduced-motion: reduce) { .db-card, .db-ring, .db-slider { transition: none; } }
    </style>
</head>
<body class="bg-slate-50 text-zinc-900 antialiased transition-colors duration-300 dark:bg-slate-950 dark:text-zinc-100">

<div
    x-data="tenantDashboard()"
    @keydown.escape.window="ticketModal = false; payModal = null; cancelModal = false"
    class="min-h-screen"
>
    <x-customer-navbar />

    <main class="mx-auto max-w-6xl px-4 pb-20 pt-24 sm:px-6 sm:pt-28" @pointermove="spot($event)">
        @php
            $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
            $valid = $invoices->where('status', '!=', 'cancelled');
            $due = $invoices->whereIn('status', ['unpaid', 'overdue']);
            $next = $due->sortBy('due_date')->first();
            $days = $next ? (int) now()->startOfDay()->diffInDays($next->due_date->copy()->startOfDay(), false) : null;
            $paid = $invoices->where('status', 'paid');
            $billedTotal = (float) $valid->sum('total_amount');
            $paidTotal = (float) $paid->sum('total_amount');
            $ratio = $billedTotal > 0 ? (int) round($paidTotal / $billedTotal * 100) : 0;
            $openTickets = $tickets->whereNotIn('status', ['resolved', 'closed'])->count();
            $doneTickets = $tickets->count() - $openTickets;
            $stayDays = $activeLease?->start_date
                ? max(0, (int) \Carbon\Carbon::parse($activeLease->start_date)->startOfDay()->diffInDays(now()->startOfDay(), false))
                : 0;

            $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonthsNoOverflow($i));
            $perMonth = fn ($set) => $months->map(fn ($m) => (int) $set->where('period_year', $m->year)->where('period_month', $m->month)->sum('total_amount'))->all();
            $late = (int) $valid->sum('late_fee');
            $utility = (int) $valid->sum('utility_amount');
            $categories = $tickets->countBy('category');
            $dash = [
                'months' => $months->map(fn ($m) => $m->locale('id')->translatedFormat('M Y'))->all(),
                'billed' => $perMonth($valid),
                'paid' => $perMonth($paid),
                'parts' => [max(0, (int) $billedTotal - $late - $utility), $utility, $late],
                'catLabels' => $categories->keys()->map(fn ($c) => ucfirst($c))->values()->all(),
                'catValues' => $categories->values()->all(),
            ];

            $events = collect();
            foreach ($invoices as $inv) {
                foreach ($inv->payments as $p) {
                    $events->push(['at' => $p->created_at, 'title' => 'Pembayaran dikirim', 'text' => $inv->invoice_number . ', ' . $rp($inv->total_amount), 'dot' => 'bg-teal-500']);
                }
            }
            foreach ($tickets as $t) {
                $events->push(['at' => $t->created_at, 'title' => 'Laporan dibuat', 'text' => $t->title, 'dot' => 'bg-indigo-400']);
            }
            $events = $events->filter(fn ($e) => $e['at'])->sortByDesc('at')->take(5);

            $statusMap = [
                'paid' => ['Lunas', '', 'bg-teal-500/15 text-teal-700 dark:text-teal-300'],
                'pending_verification' => ['Diverifikasi', '', 'bg-amber-500/15 text-amber-700 dark:text-amber-300'],
                'overdue' => ['Terlambat', '', 'bg-rose-500/15 text-rose-700 dark:text-rose-300'],
                'unpaid' => ['Belum dibayar', '', 'bg-sky-500/15 text-sky-700 dark:text-sky-300'],
                'cancelled' => ['Dibatalkan', '', 'bg-slate-500/15 text-slate-600 dark:text-slate-400'],
            ];
            $payCall = fn ($inv) => "openPayModal('" . route('invoices.upload-proof', $inv) . "', '" . route('invoices.pay', $inv) . "', '" . e($inv->invoice_number) . "', " . (int) $inv->total_amount . ')';
            $card = 'db-card rounded-3xl bg-white p-6 ring-1 ring-slate-900/5 dark:bg-slate-900/80 dark:ring-white/10';
        @endphp
        <script>window.kfDash = @js($dash);</script>

        {{-- Skeleton --}}
        <div x-show="!ready" class="grid animate-pulse gap-4 motion-reduce:animate-none lg:grid-cols-12" aria-label="Memuat dashboard">
            @foreach (['h-20 lg:col-span-12', 'h-96 lg:col-span-8', 'h-96 lg:col-span-4', 'h-36 lg:col-span-4', 'h-36 lg:col-span-4', 'h-36 lg:col-span-4'] as $shape)
                <div class="rounded-3xl bg-slate-200 dark:bg-slate-800 {{ $shape }}"></div>
            @endforeach
        </div>

        <div x-show="ready" x-cloak class="space-y-4">
            <header class="kf-rise flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Halo, {{ $user->name }}</h1>
                    @if ($activeLease)
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $activeLease->room->property->name }}, kamar {{ $activeLease->room->room_number }}</p>
                    @endif
                </div>
                @if ($activeLease && $activeLease->status === 'active')
                    <button type="button" @click="ticketModal = true" class="kf-tap rounded-full bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white">Lapor kerusakan</button>
                @endif
            </header>

            @foreach (['success' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300', 'error' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300'] as $key => $tone)
                @if (session($key))<p role="alert" class="rounded-2xl px-5 py-3 text-sm font-medium {{ $tone }}">{{ session($key) }}</p>@endif
            @endforeach
            @if ($errors->any())
                <div role="alert" class="rounded-2xl bg-rose-500/10 px-5 py-3 text-sm text-rose-700 dark:text-rose-300">
                    @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
                </div>
            @endif

            @if (! $activeLease)
                <div class="kf-rise {{ $card }} py-16 text-center">
                    <h2 class="text-2xl font-bold">Belum ada kamar aktif</h2>
                    <a href="{{ route('home') }}" class="kf-tap mt-6 inline-block rounded-full bg-teal-600 px-6 py-3 text-sm font-semibold text-white">Lihat katalog kost</a>
                </div>
            @else
                <nav class="relative grid w-full max-w-md grid-cols-3 rounded-full bg-slate-200/70 p-1 dark:bg-white/5" aria-label="Bagian dashboard">
                    <span class="db-slider absolute bottom-1 left-1 top-1 rounded-full bg-white shadow-sm dark:bg-white/15" :style="{ transform: `translateX(${['ringkasan', 'tagihan', 'laporan'].indexOf(tab) * 100}%)` }"></span>
                    @foreach (['ringkasan' => 'Ringkasan', 'tagihan' => 'Tagihan', 'laporan' => 'Laporan'] as $key => $label)
                        <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="(tab === '{{ $key }}').toString()" class="relative py-2 text-sm font-semibold">{{ $label }}</button>
                    @endforeach
                </nav>

                <div x-show="tab === 'ringkasan'" x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-y-3" class="grid gap-4 lg:grid-cols-12">
                    {{-- Grafik utama --}}
                    <section class="kf-rise {{ $card }} lg:col-span-8" style="--d: 60ms">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Total dibayar di kontrak ini</p>
                                <p class="mt-1 text-4xl font-bold tracking-tight tabular-nums" data-count="{{ (int) $paidTotal }}" data-rp>{{ $rp($paidTotal) }}</p>
                            </div>
                            <div class="flex gap-4 text-xs font-semibold text-slate-500">
                                <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-indigo-400"></i>Ditagih</span>
                                <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-teal-400"></i>Dibayar</span>
                            </div>
                        </div>
                        <div x-ref="area" class="mt-2 h-72"></div>
                    </section>

                    {{-- Status tagihan + cincin --}}
                    <section class="kf-rise {{ $card }} flex flex-col items-center text-center lg:col-span-4" style="--d: 120ms">
                        <h2 class="self-start text-lg font-bold">Kepatuhan bayar</h2>
                        <div class="relative mt-4 h-44 w-44">
                            <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90">
                                <circle cx="60" cy="60" r="52" fill="none" stroke="currentColor" stroke-width="10" class="text-slate-200 dark:text-white/10"/>
                                <circle cx="60" cy="60" r="52" fill="none" stroke="#14b8a6" stroke-width="10" stroke-linecap="round" stroke-dasharray="326.7" class="db-ring" :style="{ strokeDashoffset: ready ? {{ 326.7 - 326.7 * $ratio / 100 }} : 326.7 }"/>
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <p class="text-4xl font-bold tabular-nums"><span data-count="{{ $ratio }}">{{ $ratio }}</span>%</p>
                                <p class="text-xs text-slate-500">sudah lunas</p>
                            </div>
                        </div>
                        @if ($next)
                            <p class="mt-4 text-sm font-semibold {{ $days < 0 ? 'text-rose-500' : '' }}">{{ $days < 0 ? 'Terlambat ' . abs($days) . ' hari' : ($days === 0 ? 'Jatuh tempo hari ini' : 'Jatuh tempo ' . $days . ' hari lagi') }}</p>
                            <p class="text-xl font-bold tabular-nums">{{ $rp($next->total_amount) }}</p>
                            <button type="button" @click="{{ $payCall($next) }}" class="kf-tap mt-auto w-full rounded-full bg-teal-600 py-3 text-sm font-bold text-white">Bayar sekarang</button>
                        @else
                            <p class="mt-4 text-sm text-slate-500">{{ $invoices->contains('status', 'pending_verification') ? 'Bukti transfer sedang diverifikasi.' : 'Tidak ada tagihan yang harus dibayar.' }}</p>
                            <button type="button" @click="tab = 'tagihan'" class="kf-tap mt-auto w-full rounded-full bg-slate-100 py-3 text-sm font-semibold dark:bg-white/10">Lihat tagihan</button>
                        @endif
                    </section>

                    {{-- Komposisi --}}
                    <section class="kf-rise {{ $card }} lg:col-span-4" style="--d: 180ms">
                        <h2 class="text-lg font-bold">Komposisi tagihan</h2>
                        @if ($billedTotal > 0)<div x-ref="donut" class="mt-3"></div>@else<p class="mt-6 text-sm text-slate-500">Belum ada tagihan.</p>@endif
                    </section>

                    {{-- Laporan per kategori --}}
                    <section class="kf-rise {{ $card }} lg:col-span-4" style="--d: 240ms">
                        <h2 class="text-lg font-bold">Laporan per kategori</h2>
                        <p class="text-sm text-slate-500">{{ $openTickets }} aktif, {{ $doneTickets }} selesai</p>
                        @if ($tickets->isNotEmpty())<div x-ref="cats"></div>@else<p class="mt-6 text-sm text-slate-500">Belum ada laporan.</p>@endif
                    </section>

                    {{-- Masa sewa --}}
                    <section class="kf-rise db-card relative overflow-hidden rounded-3xl bg-linear-to-br from-teal-600 via-teal-800 to-indigo-950 p-6 text-white lg:col-span-4" style="--d: 300ms">
                        <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">{{ $activeLease->status === 'active' ? 'Sewa aktif' : 'Menunggu persetujuan' }}</span>
                        <p class="mt-5 text-5xl font-bold tabular-nums" data-count="{{ $stayDays }}">{{ $stayDays }}</p>
                        <p class="text-sm text-white/70">hari sejak sewa dimulai</p>
                        <dl class="mt-5 space-y-1.5 text-sm tabular-nums">
                            <div class="flex justify-between"><dt class="text-white/70">Sewa per bulan</dt><dd class="font-semibold">{{ $rp($activeLease->monthly_rent) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-white/70">Deposit</dt><dd class="font-semibold">{{ $rp($activeLease->deposit_amount) }}</dd></div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <a href="{{ route('rooms.show', $activeLease->room) }}" class="kf-tap rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-900">Detail kamar</a>
                            @if ($activeLease->status === 'pending')
                                <button type="button" @click="cancelModal = true" class="kf-tap rounded-full bg-white/10 px-4 py-2 text-sm font-semibold">Batalkan pengajuan</button>
                            @endif
                        </div>
                    </section>

                    {{-- Aktivitas --}}
                    <section class="kf-rise {{ $card }} lg:col-span-12" style="--d: 360ms">
                        <h2 class="text-lg font-bold">Aktivitas terbaru</h2>
                        <ol class="mt-4 space-y-1">
                            @forelse ($events as $event)
                                <li class="flex items-center gap-4 rounded-2xl px-3 py-3 transition-colors hover:bg-slate-500/10">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $event['dot'] }}"></span>
                                    <span class="min-w-0 flex-1"><span class="block text-sm font-semibold">{{ $event['title'] }}</span><span class="block truncate text-sm text-slate-500">{{ $event['text'] }}</span></span>
                                    <time class="shrink-0 text-xs text-slate-500">{{ $event['at']->locale('id')->diffForHumans() }}</time>
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">Belum ada aktivitas.</li>
                            @endforelse
                        </ol>
                    </section>
                </div>

                <div x-show="tab === 'tagihan'" x-cloak x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-y-3">
                    {{-- Tagihan --}}
                    <section class="kf-rise {{ $card }}" style="--d: 480ms">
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
                </div>

                <div x-show="tab === 'laporan'" x-cloak x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-y-3">
                    {{-- Laporan --}}
                    <section class="kf-rise {{ $card }}" style="--d: 540ms">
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
            <div class="mb-4 grid @env('local') grid-cols-2 @else grid-cols-1 @endenv gap-1 rounded-xl bg-zinc-100 p-1 text-xs font-semibold dark:bg-white/5">
                <button
                    type="button"
                    @click="payTab = 'manual'"
                    :class="payTab === 'manual' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'"
                    class="rounded-lg py-2 transition"
                >
                    Upload Bukti Transfer
                </button>
                @env('local')
                    <button
                        type="button"
                        @click="payTab = 'sandbox'"
                        :class="payTab === 'sandbox' ? 'bg-white text-zinc-900 shadow-sm dark:bg-teal-500 dark:text-zinc-950' : 'text-zinc-500 dark:text-zinc-400'"
                        class="rounded-lg py-2 transition"
                    >
                        Simulasi Sandbox
                    </button>
                @endenv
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

            @env('local')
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
            @endenv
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
                    this.$nextTick(() => {
                        this.countUp();
                        this.draw();
                    });
                }, 450);
            },

            // Angka naik dari nol; nilai akhir sudah dirender server
            tab: 'ringkasan',

            // Sorotan halus mengikuti kursor di atas kartu
            spot(event) {
                const card = event.target.closest('.db-card');
                if (!card) return;
                const box = card.getBoundingClientRect();
                card.style.setProperty('--x', `${event.clientX - box.left}px`);
                card.style.setProperty('--y', `${event.clientY - box.top}px`);
            },

            draw() {
                if (!window.ApexCharts || !window.kfDash) return;

                const d = window.kfDash;
                const money = (v) => 'Rp ' + this.formatRp(Math.round(v));
                const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const charts = [];

                const make = (ref, options) => {
                    if (!ref) return;
                    const chart = new ApexCharts(ref, {
                        ...options,
                        theme: { mode: this.isDark ? 'dark' : 'light' },
                        chart: {
                            background: 'transparent',
                            fontFamily: 'Plus Jakarta Sans, sans-serif',
                            toolbar: { show: false },
                            zoom: { enabled: false },
                            animations: { enabled: !calm, easing: 'easeinout', speed: 1100 },
                            ...options.chart,
                        },
                    });
                    chart.render();
                    charts.push(chart);
                };

                make(this.$refs.area, {
                    chart: { type: 'area', height: 288 },
                    series: [{ name: 'Ditagih', data: d.billed }, { name: 'Dibayar', data: d.paid }],
                    colors: ['#818cf8', '#2dd4bf'],
                    stroke: { curve: 'smooth', width: 3 },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.02 } },
                    markers: { size: 4, strokeWidth: 0, hover: { size: 7 } },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    grid: { borderColor: 'rgba(148,163,184,0.15)', strokeDashArray: 4 },
                    xaxis: { categories: d.months, axisBorder: { show: false }, axisTicks: { show: false } },
                    yaxis: { min: 0, labels: { formatter: (v) => (v / 1000000).toFixed(1).replace('.', ',') + ' jt' } },
                    tooltip: { shared: true, intersect: false, y: { formatter: money } },
                });

                make(this.$refs.donut, {
                    chart: { type: 'donut', height: 260 },
                    series: d.parts,
                    labels: ['Sewa', 'Utilitas', 'Denda'],
                    colors: ['#14b8a6', '#818cf8', '#fb7185'],
                    stroke: { width: 0 },
                    dataLabels: { enabled: false },
                    legend: { position: 'bottom' },
                    plotOptions: { pie: { donut: { size: '74%', labels: { show: true, value: { formatter: (v) => money(v) }, total: { show: true, label: 'Total', formatter: (w) => money(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
                    tooltip: { y: { formatter: money } },
                });

                make(this.$refs.cats, {
                    chart: { type: 'bar', height: 210 },
                    series: [{ name: 'Laporan', data: d.catValues }],
                    colors: ['#818cf8'],
                    plotOptions: { bar: { horizontal: true, borderRadius: 8, barHeight: '45%' } },
                    dataLabels: { enabled: false },
                    grid: { show: false },
                    xaxis: { categories: d.catLabels, labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } },
                });

                this.$watch('isDark', (dark) => charts.forEach((c) => c.updateOptions({ theme: { mode: dark ? 'dark' : 'light' }, chart: { background: 'transparent' } })));
            },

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