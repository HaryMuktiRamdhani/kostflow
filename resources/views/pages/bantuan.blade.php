@php
    $rawWa = env('OWNER_WHATSAPP', '6281234567890');
    $cleanWa = preg_replace('/\D+/', '', (string) $rawWa);
    if (str_starts_with($cleanWa, '0')) {
        $cleanWa = '62'.substr($cleanWa, 1);
    }
    $waUrl = 'https://wa.me/'.$cleanWa.'?text='.urlencode('Halo Pengelola KostFlow, saya butuh bantuan mengenai kamar / pembayaran.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bantuan & Kontak — KostFlow</title>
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

<div x-data="kfHelpPage()" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-4xl px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <span class="inline-flex rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                Pusat Bantuan
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Ada kendala atau pertanyaan?</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Cek jawaban cepat di bawah atau langsung hubungi pengelola KostFlow lewat WhatsApp.
            </p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-2xl border border-emerald-500/30 bg-emerald-50/70 p-6 transition hover:border-emerald-500/60 dark:bg-emerald-500/10">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Respons Cepat</p>
                <h2 class="mt-2 text-lg font-bold">Chat WhatsApp Pengelola →</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Tanya ketersediaan kamar, jadwal survei, atau konfirmasi transfer.</p>
            </a>

            <a href="{{ route('dashboard') }}" class="rounded-2xl border border-zinc-200/80 bg-white p-6 transition hover:border-teal-500/50 dark:border-white/10 dark:bg-[#141923]">
                <p class="text-xs font-bold uppercase tracking-wider text-teal-600 dark:text-teal-400">Penyewa Aktif</p>
                <h2 class="mt-2 text-lg font-bold">Buka Dashboard Penyewa →</h2>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Cek status tagihan, upload ulang bukti transfer, atau lapor kerusakan kamar.</p>
            </a>
        </div>

        <div class="mt-8 space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Pertanyaan Umum (FAQ)</h2>
            @foreach ([
                ['q' => 'Berapa lama verifikasi bukti transfer?', 'a' => 'Pengelola memverifikasi mutasi rekening secepatnya pada jam operasional (08.00–21.00 WIB). Status langsung berubah di Dashboard dan notifikasi dikirim ke email kamu.'],
                ['q' => 'Bagaimana jika bukti transfer saya ditolak?', 'a' => 'Alasan penolakan dari admin akan tampil jelas di kartu tagihan dan email. Kamu bisa langsung klik Upload Ulang Bukti tanpa perlu mengulang booking dari awal.'],
                ['q' => 'Apakah saya bisa membatalkan pengajuan sewa?', 'a' => 'Ya, selama status pengajuan masih Menunggu, klik tombol Batalkan Pengajuan di Dashboard agar kamar kembali tersedia untuk orang lain.'],
                ['q' => 'Apa fungsi QR Code pada kwitansi PDF?', 'a' => 'QR Code bisa dipindai untuk memverifikasi keaslian nomor invoice dan status pelunasan langsung dari server KostFlow.'],
            ] as $i => $faq)
                <div class="rounded-2xl border border-zinc-200/80 bg-white dark:border-white/10 dark:bg-[#141923]">
                    <button
                        type="button"
                        @click="openFaq = (openFaq === {{ $i }} ? null : {{ $i }})"
                        class="flex w-full items-center justify-between px-5 py-4 text-left text-sm font-semibold"
                    >
                        <span>{{ $faq['q'] }}</span>
                        <span class="ml-3 text-teal-600 dark:text-teal-400" x-text="openFaq === {{ $i }} ? '−' : '+'"></span>
                    </button>
                    <div x-show="openFaq === {{ $i }}" x-cloak class="border-t border-zinc-100 px-5 py-3.5 text-sm leading-relaxed text-zinc-600 dark:border-white/10 dark:text-zinc-400">
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </main>
</div>

<script>
    function kfHelpPage() {
        return {
            openFaq: 0,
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