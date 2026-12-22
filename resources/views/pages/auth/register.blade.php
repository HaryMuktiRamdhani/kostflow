<x-layouts::auth title="Daftar">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Buat akun KostFlow" description="Daftar dalam hitungan detik untuk mulai mencari dan menyewa kamar." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="name"
                label="Nama Lengkap"
                type="text"
                placeholder="Nama sesuai KTP"
                required
                :value="old('name')"
                autofocus
                autocomplete="name"
            />

            <flux:input
                name="email"
                label="Alamat Email"
                type="email"
                placeholder="nama@email.com"
                required
                :value="old('email')"
                autocomplete="email"
            />

            <div class="grid items-start gap-5 sm:grid-cols-2 sm:gap-3">
            <flux:input
                name="password"
                label="Kata Sandi"
                type="password"
                placeholder="Minimal 8 karakter"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                label="Konfirmasi Kata Sandi"
                type="password"
                placeholder="Ulangi kata sandi"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
            </div>

            <flux:button type="submit" variant="primary" class="kf-submit w-full" data-test="register-user-button">
                Buat Akun
            </flux:button>
        </form>

        <div class="flex flex-col gap-4">
            <div class="flex items-center gap-3">
                <div class="grow border-t border-white/10"></div>
                <span class="text-xs text-zinc-400">atau lanjutkan dengan</span>
                <div class="grow border-t border-white/10"></div>
            </div>

            <div class="flex justify-center gap-4">
                <a href="{{ route('auth.google.redirect') }}" class="kf-social flex h-11 w-11 items-center justify-center rounded-full bg-white" aria-label="Daftar dengan Google" title="Daftar dengan Google">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.1-2.96l-3.88-3.05c-1.1.74-2.51 1.18-4.22 1.18-3.25 0-6.01-2.2-6.99-5.15H1.01v3.14A11.99 11.99 0 0 0 12 24Z"/>
                    <path fill="#FBBC05" d="M5.01 14.02a7.21 7.21 0 0 1 0-4.04V6.84H1.01a12 12 0 0 0 0 10.32l4-3.14Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.8 0 3.41.62 4.69 1.84l3.52-3.52C18.07 1.19 15.3 0 12 0A11.99 11.99 0 0 0 1.01 6.84l4 3.14c.98-2.95 3.74-5.23 6.99-5.23Z"/>
                </svg>
                </a>

                {{-- Belum aktif: ganti jadi <a href> kalau route GitHub sudah ada --}}
                <button type="button" class="kf-social flex h-11 w-11 cursor-not-allowed items-center justify-center rounded-full border border-white/15 bg-white/5 text-zinc-300 hover:border-white/40" aria-disabled="true" aria-label="Daftar dengan GitHub (Segera hadir)" title="Daftar dengan GitHub — Segera hadir">
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                        <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/>
                    </svg>
                </button>
            </div>
        </div>

        <p class="text-center text-sm text-zinc-400">
            Sudah punya akun?
            <flux:link :href="route('login')" wire:navigate>Masuk</flux:link>
        </p>
    </div>
</x-layouts::auth>