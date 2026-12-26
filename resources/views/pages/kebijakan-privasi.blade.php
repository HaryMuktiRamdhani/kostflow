<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan Privasi — KostFlow</title>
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
    $waUrl = "https://wa.me/{$cleanWa}?text=".urlencode('Halo Pengelola KostFlow, saya ingin bertanya terkait Kebijakan Privasi dan data akun saya.');
@endphp

<div x-data="kfLegalPage()" class="min-h-screen overflow-x-clip">
    <x-customer-navbar />

    <main data-kf-reveal class="mx-auto max-w-4xl px-4 pb-12 pt-28 sm:px-6 sm:pt-32">
        <div class="text-center">
            <span class="inline-flex rounded-full border border-teal-500/25 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                Dokumen Hukum
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Kebijakan Privasi</h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
                Komitmen KostFlow dalam menjaga keamanan dan kerahasiaan data pribadi penyewa maupun calon penyewa.
            </p>
            <p class="mt-2 text-xs text-zinc-400">Terakhir diperbarui: {{ date('d F Y') }}</p>
        </div>

        <div class="mt-10 space-y-5">
            @foreach ([
                ['1. Data yang Kami Kumpulkan', 'Saat menggunakan layanan KostFlow, kami mengumpulkan data yang Anda berikan secara langsung, meliputi nama lengkap, alamat email, nomor WhatsApp/telepon, foto profil (opsional), bukti transfer pembayaran, serta detail laporan kerusakan kamar beserta catatan pendukung.'],
                ['2. Tujuan Penggunaan Data', 'Data digunakan untuk memproses pendaftaran dan verifikasi akun (OTP email), mengelola pengajuan serta kontrak sewa kamar, menerbitkan dan memverifikasi tagihan serta kwitansi PDF resmi, menindaklanjuti laporan kerusakan fasilitas, dan mengirimkan pemberitahuan penting terkait hunian Anda.'],
                ['3. Keamanan & Penyimpanan Data', 'Kami menerapkan langkah pengamanan teknis untuk melindungi data Anda. Kata sandi disimpan dalam bentuk hash terenkripsi. File sensitif seperti bukti pembayaran dan foto profil disimpan di penyimpanan privat (private storage) yang hanya dapat diakses oleh penyewa pemilik akun dan pengelola berwenang.'],
                ['4. Pembagian Data kepada Pihak Ketiga', 'KostFlow tidak menjual atau menyewakan data pribadi Anda kepada pihak ketiga. Data hanya dibagikan sejauh diperlukan untuk operasional layanan inti (seperti pengiriman email notifikasi OTP atau transaksi) atau jika diwajibkan oleh peraturan perundang-undangan yang berlaku.'],
                ['5. Hak Pengguna atas Data Pribadi', 'Anda berhak memperbarui nama, email, nomor WhatsApp, dan foto profil kapan saja melalui halaman Profil Saya. Jika Anda ingin meminta penghapusan akun atau data pribadi yang sudah tidak terikat kontrak aktif, silakan hubungi pengelola melalui kontak resmi di bawah ini.'],
                ['6. Cookie & Preferensi Lokal', 'KostFlow menggunakan penyimpanan lokal browser (localStorage) untuk menyimpan preferensi tema (Light/Dark mode) serta daftar kamar favorit Anda, dan session cookie untuk menjaga keamanan autentikasi saat masuk ke akun.'],
            ] as [$heading, $body])
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $heading }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $body }}</p>
                </section>
            @endforeach

            <section class="rounded-2xl border border-teal-500/25 bg-teal-50/60 p-6 dark:border-teal-500/20 dark:bg-teal-500/10">
                <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">7. Hubungi Pengelola</h2>
                <p class="mt-2 text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                    Jika memiliki pertanyaan seputar kebijakan privasi atau permintaan terkait data pribadi, hubungi tim pengelola KostFlow melalui WhatsApp resmi.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-700">
                        Hubungi via WhatsApp
                    </a>
                    <a href="{{ route('terms') }}" class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-white/10 dark:bg-white/5 dark:text-zinc-200 dark:hover:bg-white/10">
                        Lihat Syarat &amp; Ketentuan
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
