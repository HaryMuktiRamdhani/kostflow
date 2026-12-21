<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Invoice — KostFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F6F7F9] p-4 text-zinc-900 dark:bg-[#0D1017] dark:text-zinc-100">
    <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#141923]">
        @if ($invoice)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                ✓ Dokumen Valid & Terdaftar
            </span>
            <h1 class="mt-3 text-xl font-bold">{{ $invoice->invoice_number }}</h1>
            <p class="text-xs text-zinc-500">{{ $invoice->organization->name }} · {{ $invoice->lease->room->property->name }}</p>

            <div class="mt-5 space-y-2 rounded-xl bg-zinc-50 p-4 text-sm dark:bg-white/5">
                <div class="flex justify-between"><span class="text-zinc-500">Penyewa</span><span class="font-semibold">{{ $invoice->lease->tenant->name }}</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Kamar</span><span class="font-semibold">{{ $invoice->lease->room->room_number }}</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Total</span><span class="font-bold tabular-nums text-teal-600">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Status</span><span class="font-semibold uppercase">{{ $invoice->status }}</span></div>
            </div>
        @else
            <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700">
                ✕ Invoice Tidak Ditemukan
            </span>
            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                Nomor invoice <strong>{{ $invoiceNumber }}</strong> tidak terdaftar di sistem KostFlow.
            </p>
        @endif

        <a href="{{ route('home') }}" class="mt-6 block w-full rounded-xl bg-teal-600 py-2.5 text-center text-sm font-semibold text-white hover:bg-teal-700">
            Kembali ke KostFlow
        </a>
    </div>
</body>
</html>