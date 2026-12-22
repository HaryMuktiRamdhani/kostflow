<x-layouts::auth :title="__('Verifikasi OTP Email')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Verifikasi Kode OTP"
            :description="'Kami sudah mengirim kode OTP 6 digit ke ' . auth()->user()->email . '. Cek inbox atau folder Spam.'"
        />

        @if (session('status') === 'otp-sent' || session('status') === 'verification-link-sent')
            <flux:text class="text-center font-medium text-green-600! dark:text-green-400!">
                Kode OTP baru sudah dikirim ke email kamu.
            </flux:text>
        @endif

        <form method="POST" action="{{ route('otp.verify') }}" class="flex flex-col gap-5">
            @csrf

            <div>
                <flux:input
                    name="otp"
                    label="Kode OTP (6 digit)"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="123456"
                    required
                    autofocus
                    class="text-center font-mono text-2xl tracking-[0.4em]"
                />
            </div>

            <flux:button type="submit" variant="primary" class="w-full">
                Verifikasi & Masuk
            </flux:button>
        </form>

        <div class="flex flex-col items-center gap-2">
            <form method="POST" action="{{ route('otp.resend') }}" class="w-full">
                @csrf
                <flux:button variant="outline" type="submit" class="w-full">
                    Kirim Ulang Kode OTP
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    Keluar
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>