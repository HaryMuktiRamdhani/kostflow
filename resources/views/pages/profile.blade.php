<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Saya — KostFlow</title>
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

<div x-data="kfProfilePage()" class="min-h-screen">
    <x-customer-navbar />

    <main class="mx-auto max-w-5xl space-y-6 px-4 pb-20 pt-28 sm:px-6 sm:pt-32">
        {{-- Header --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Akun</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Profil Saya</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Kelola foto profil, informasi kontak, dan keamanan kata sandi akun KostFlow kamu.</p>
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
        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-500/15 dark:text-rose-200">
                <p class="font-semibold">Periksa kembali data kamu:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kolom Kiri: Kartu Identitas --}}
            <aside class="space-y-4 lg:col-span-4">
                <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 text-center shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <div class="mx-auto flex h-24 w-24 items-center justify-center overflow-hidden rounded-full border-2 border-teal-500/40 bg-teal-600/10 text-2xl font-extrabold text-teal-600 dark:bg-teal-500/20 dark:text-teal-300">
                        @if ($user->avatar_path)
                            <img src="{{ route('profile.avatar', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                        @else
                            {{ $user->initials() }}
                        @endif
                    </div>

                    <h2 class="mt-4 text-lg font-bold">{{ $user->name }}</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</p>

                    <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5">
                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:bg-teal-500/20 dark:text-teal-300">
                            {{ $user->hasAnyRole(['super_admin', 'owner', 'staff']) ? 'Pengelola' : 'Penyewa' }}
                        </span>
                        @if ($user->email_verified_at)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                Terverifikasi
                            </span>
                        @endif
                    </div>

                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('profile.avatar.delete') }}" class="mt-4" @submit="if (!confirm('Hapus foto profil saat ini?')) { $event.preventDefault(); }">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-400">
                                Hapus Foto Profil
                            </button>
                        </form>
                    @endif
                </div>

                <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <p class="text-xs font-bold uppercase tracking-wider text-zinc-400">Ringkasan Akun</p>
                    <div class="mt-3 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-zinc-500 dark:text-zinc-400">Status Hunian</span>
                            <span class="font-semibold">{{ $activeLease ? ($activeLease->status === 'active' ? 'Aktif' : 'Menunggu') : 'Belum Sewa' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500 dark:text-zinc-400">Total Transaksi</span>
                            <span class="font-semibold tabular-nums">{{ $invoiceCount }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500 dark:text-zinc-400">Bergabung</span>
                            <span class="font-semibold">{{ $user->created_at?->format('M Y') }}</span>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Kolom Kanan: Form Profil & Kata Sandi --}}
            <div class="space-y-6 lg:col-span-8">
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <h3 class="text-base font-bold">Informasi Pribadi</h3>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Perbarui nama, email, nomor WhatsApp, dan foto profil kamu.</p>

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="mb-1 block text-xs font-semibold">Foto Profil (JPG/PNG/WEBP, maks. 2 MB)</label>
                            <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-teal-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:border-white/10 dark:bg-white/5">
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Nama Lengkap</label>
                                <input type="text" name="name" required value="{{ old('name', $user->name) }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Nomor WhatsApp</label>
                                <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="081234567890" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold">Alamat Email</label>
                            <input type="email" name="email" required value="{{ old('email', $user->email) }}" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="rounded-xl bg-teal-600 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-700 active:scale-95">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </section>

                <section class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
                    <h3 class="text-base font-bold">Keamanan Kata Sandi</h3>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Gunakan kata sandi yang kuat dan tidak dipakai di aplikasi lain.</p>

                    <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="mb-1 block text-xs font-semibold">Kata Sandi Saat Ini</label>
                            <input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Kata Sandi Baru</label>
                                <input type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Konfirmasi Kata Sandi Baru</label>
                                <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-sm outline-none focus:border-teal-500 dark:border-white/10 dark:bg-white/5">
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="rounded-xl border border-zinc-200 bg-zinc-900 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-zinc-800 dark:border-white/15 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">
                                Ubah Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </main>
</div>

<script>
    function kfProfilePage() {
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