<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cara Sewa — KostFlow</title>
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

<div x-data="kfSimplePage()" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-4xl px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <span class="inline-flex rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                Panduan Penyewa
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Cara sewa kamar di KostFlow</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Dari pilih kamar sampai terima kwitansi PDF resmi — semuanya transparan dalam 4 langkah singkat.
            </p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2">
            @foreach ([
                ['01', 'Pilih kamar di Katalog', 'Filter kost berdasarkan kota, tipe (Putra/Putri/Campur), dan batas harga. Buka Detail & Galeri untuk melihat foto serta fasilitas lengkap.'],
                ['02', 'Ajukan Sewa & Konfirmasi', 'Klik Ajukan Sewa, pilih tanggal mulai masuk, isi nomor WhatsApp aktif, lalu cek rincian sewa bulan pertama ditambah deposit.'],
                ['03', 'Upload Bukti Transfer', 'Buka Dashboard → Tagihan, lalu unggah bukti transfer (JPG/PNG/WEBP/PDF maks. 4 MB). Kamar ditahan selama 24 jam selama proses pengajuan.'],
                ['04', 'Verifikasi Admin & Kwitansi', 'Pengelola memeriksa mutasi dan memberi catatan persetujuan atau alasan penolakan lewat email & dashboard. Setelah lunas, unduh kwitansi PDF + QR.'],
            ] as [$step, $title, $desc])
                <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-teal-600/10 text-xs font-extrabold text-teal-600 dark:bg-teal-500/20 dark:text-teal-300">{{ $step }}</span>
                    <h2 class="mt-4 text-base font-bold">{{ $title }}</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $desc }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-8 rounded-2xl border border-zinc-200/80 bg-white p-6 dark:border-white/10 dark:bg-[#141923]">
            <h2 class="text-base font-bold">Ketentuan singkat</h2>
            <ul class="mt-3 space-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                <li>• Satu akun hanya dapat memiliki 1 sewa aktif atau pengajuan menunggu dalam waktu bersamaan.</li>
                <li>• Pengajuan yang belum dibayar atau diverifikasi melewati 24 jam akan batal otomatis agar kamar kembali tersedia.</li>
                <li>• Kamu bisa membatalkan pengajuan langsung dari Dashboard sebelum kontrak diaktifkan pengelola.</li>
            </ul>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-700">Lihat Katalog Kamar</a>
                <a href="{{ route('help') }}" class="rounded-xl border border-zinc-200 px-4 py-2.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:text-zinc-200 dark:hover:bg-white/10">Tanya Pengelola</a>
            </div>
        </div>
    </main>
</div>

<script>
    function kfSimplePage() {
        return {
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