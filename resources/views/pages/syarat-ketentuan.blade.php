<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Syarat &amp; Ketentuan — KostFlow</title>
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
@php
    $rawWa = config('app.owner_whatsapp', '6281234567890');
    $cleanWa = preg_replace('/\D+/', '', (string) $rawWa) ?: '6281234567890';
    if (\Illuminate\Support\Str::startsWith($cleanWa, '0')) {
        $cleanWa = '62'.substr($cleanWa, 1);
    }
    $waUrl = "https://wa.me/{$cleanWa}?text=".urlencode('Halo Pengelola KostFlow, saya ingin bertanya terkait Syarat & Ketentuan sewa.');
@endphp

<div x-data="kfLegalPage()" class="min-h-screen overflow-x-clip">
    <x-customer-navbar />

    <main data-kf-reveal class="mx-auto max-w-4xl px-4 pb-12 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <span class="inline-flex rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                Dokumen Hukum
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Syarat &amp; Ketentuan</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Ketentuan penggunaan platform KostFlow untuk pengajuan sewa, pembayaran, dan pengelolaan hunian.
            </p>
            <p class="mt-2 text-xs text-zinc-400">Terakhir diperbarui: {{ date('d F Y') }}</p>
        </div>

        <div class="mt-10 space-y-5">
            @foreach ([
                ['1. Pendaftaran & Verifikasi Akun (OTP)', 'Pengguna wajib memberikan informasi yang benar dan aktif saat mendaftar. Fitur pengajuan sewa, transaksi, laporan kerusakan, dan favorit hanya dapat digunakan setelah alamat email diverifikasi melalui kode OTP 6 digit atau login OAuth (Google/GitHub) yang terverifikasi. Pengguna bertanggung jawab menjaga kerahasiaan kata sandi akunnya.'],
                ['2. Pengajuan Sewa & Batas Konfirmasi 24 Jam', 'Satu akun hanya dapat memiliki 1 pengajuan sewa menunggu (pending) atau 1 kontrak sewa aktif dalam waktu bersamaan. Saat pengajuan dibuat, kamar akan ditahan (booked) selama 24 jam. Apabila dalam 24 jam belum ada bukti transfer yang dikirim untuk diverifikasi, pengajuan akan dibatalkan otomatis agar kamar kembali tersedia bagi calon penyewa lain.'],
                ['3. Pembayaran & Verifikasi Transfer', 'Pembayaran sewa bulan pertama (beserta deposit jika berlaku) dan tagihan bulanan dilakukan melalui transfer ke rekening resmi pengelola. Penyewa wajib mengunggah bukti transfer yang asli, jelas, dan sesuai nominal tagihan. Pengelola akan memeriksa mutasi rekening; setelah disetujui, status tagihan berubah menjadi Lunas, kontrak pending otomatis aktif, dan kwitansi PDF + QR dapat diunduh.'],
                ['4. Tagihan Bulanan & Denda Keterlambatan', 'Tagihan bulanan diterbitkan otomatis sesuai tanggal mulai sewa (start date) dan hari penagihan kontrak yang sudah aktif. Tagihan yang melewati tanggal jatuh tempo dan belum lunas dapat berstatus Terlambat (overdue) serta dikenakan denda keterlambatan harian sesuai kebijakan yang berlaku pada properti terkait.'],
                ['5. Penggunaan Fitur Laporan Kerusakan', 'Penyewa dengan kontrak aktif dapat mengajukan laporan kerusakan fasilitas kamar melalui menu Laporan. Mohon sampaikan judul, kategori, prioritas, dan deskripsi secara jujur dan jelas agar pengelola dapat segera menjadwalkan tindak lanjut perbaikan.'],
                ['6. Pembatalan & Perubahan Kebijakan', 'Penyewa dapat membatalkan pengajuan sewa berstatus menunggu (pending) langsung melalui Dashboard sebelum kontrak diaktifkan. Pembatalan atau penyesuaian kontrak yang sudah aktif mengikuti kesepakatan bersama pengelola. KostFlow dapat memperbarui syarat & ketentuan ini sewaktu-waktu; versi terbaru selalu ditampilkan pada halaman ini.'],
            ] as [$heading, $body])
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $heading }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $body }}</p>
                </section>
            @endforeach

            <section class="rounded-2xl border border-teal-500/25 bg-teal-50/60 p-6 dark:border-teal-500/20 dark:bg-teal-500/10">
                <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Butuh Klarifikasi Lebih Lanjut?</h2>
                <p class="mt-2 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                    Jika ada pertanyaan mengenai aturan sewa, pembayaran, atau pembatalan, silakan hubungi tim pengelola KostFlow.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-700">
                        Hubungi via WhatsApp
                    </a>
                    <a href="{{ route('privacy') }}" class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10">
                        Lihat Kebijakan Privasi
                    </a>
                </div>
            </section>
        </div>
    </main>

    <x-customer-footer />
</div>

<script>
    function kfLegalPage() {
        return {
            isDark: document.documentElement.classList.contains('dark'),
            toggleTheme(event) {
                this.isDark = window.kfToggleTheme(event);
            }
        };
    }
</script>
@livewireScripts
</body>
</html>
