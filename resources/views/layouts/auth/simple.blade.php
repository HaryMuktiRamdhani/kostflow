<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
        <style>
            /* Variabel aksen dipasang di wrapper supaya tidak bocor ke dashboard */
            .kf-auth {
                --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
                --color-accent: #e11d48;
                --color-accent-content: #ff6f66;
                --color-accent-foreground: #ffffff;
                font-family: var(--font-sans);
                color-scheme: dark;
            }
            .kf-scrim { background: rgb(9 11 15 / .72); }
            @media (min-width: 64rem) {
                .kf-scrim {
                    background: linear-gradient(
                        90deg,
                        rgb(9 11 15 / .05) 0%,
                        rgb(9 11 15 / .35) 44%,
                        rgb(9 11 15 / .62) 64%,
                        rgb(9 11 15 / .45) 100%
                    );
                }
            }

            .kf-auth input[data-flux-control] {
                background-color: rgb(255 255 255 / .04);
                border-color: rgb(255 255 255 / .1);
                color: #fff;
                transition: border-color .2s, box-shadow .2s;
            }
            .kf-auth input[data-flux-control]::placeholder { color: #71717a; }
            .kf-auth input[data-flux-control]:focus {
                outline: none;
                border-color: rgb(255 45 32 / .7);
                box-shadow: 0 0 0 2px rgb(255 45 32 / .2);
            }
            .kf-auth input[data-flux-control][aria-invalid="true"] { border-color: #f87171; }

            .kf-auth .kf-submit { transition: background-color .2s, transform .15s; }
            .kf-auth .kf-submit:hover { background-color: #be123c; }
            .kf-auth .kf-submit:active { transform: scale(.99); }

            .kf-social { transition: transform .2s, border-color .2s, box-shadow .2s; }
            .kf-social:hover { transform: translateY(-2px); box-shadow: 0 0 0 3px rgb(255 255 255 / .12); }
            .kf-social:active { transform: scale(.95); }
            .kf-social:focus-visible { outline: 2px solid #ff2d20; outline-offset: 3px; }

            @keyframes kf-rise { from { opacity: 0; transform: translateY(12px); } }
            @keyframes kf-settle { from { transform: scale(1.03); } }

            .kf-bg { animation: kf-settle 1.2s cubic-bezier(.22, 1, .36, 1) both; }
            .kf-panel, .kf-brand, .kf-slot > div > * { animation: kf-rise .55s cubic-bezier(.22, 1, .36, 1) both; }
            .kf-slot > div > :nth-child(1) { animation-delay: 60ms; }
            .kf-slot > div > :nth-child(2) { animation-delay: 120ms; }
            .kf-slot > div > :nth-child(3) { animation-delay: 180ms; }
            .kf-slot > div > :nth-child(4) { animation-delay: 240ms; }
            .kf-slot > div > :nth-child(n+5) { animation-delay: 300ms; }

            @media (prefers-reduced-motion: reduce) {
                .kf-auth *, .kf-auth *::before, .kf-auth *::after { animation: none !important; transition: none !important; }
                .kf-social:hover, .kf-social:active, .kf-auth .kf-submit:active { transform: none; }
            }
        </style>
    </head>
    <body class="min-h-svh bg-[#090b0f] antialiased">
        <div class="kf-auth dark relative isolate min-h-svh text-white">
            <div class="fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
                <img
                    src="{{ asset('images/auth-bg.jpg') }}"
                    alt=""
                    class="kf-bg absolute inset-0 h-full w-full object-cover object-[25%_center] lg:object-center"
                >
                <div class="kf-scrim absolute inset-0"></div>
            </div>

            <div class="grid min-h-svh lg:grid-cols-[minmax(0,44%)_minmax(0,40%)_minmax(0,16%)]">
                <div class="hidden items-end p-10 lg:flex xl:p-14">
                    <p class="text-sm font-medium text-zinc-300">Hunian terkelola. Tanpa ribet.</p>
                </div>

                <main class="flex min-w-0 items-center justify-center px-4 py-8 sm:p-8">
                    <div class="kf-panel w-full max-w-100px rounded-2xl border border-white/10 bg-zinc-950/75 p-7 shadow-2xl backdrop-blur-md sm:p-8">
                        <a href="{{ route('home') }}" class="kf-brand mb-8 inline-flex items-center gap-2.5 rounded-md" wire:navigate>
                            <img src="{{ asset('images/kostflow-logo.png') }}" alt="" width="36" height="36" class="h-9 w-9 object-contain">
                            <span class="text-xl font-bold tracking-tight text-white">KostFlow</span>
                        </a>

                        <div class="kf-slot">
                            {{ $slot }}
                        </div>
                    </div>
                </main>

                <div class="hidden lg:block" aria-hidden="true"></div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>