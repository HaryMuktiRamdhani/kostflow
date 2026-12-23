<x-filament-panels::page>
    @php
        $data = $this->reportData;
        $years = range((int) now()->year + 1, 2024);
        $months = [
            '' => 'Semua Bulan (1 Tahun)',
            '1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April',
            '5' => 'Mei', '6' => 'Juni', '7' => 'Juli', '8' => 'Agustus',
            '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];
        $exportParams = array_filter([
            'year' => $this->year,
            'month' => $this->month !== '' ? (int) $this->month : null,
            'status' => 'all',
        ], fn ($v) => ! is_null($v));
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Tahun</label>
                    <select wire:model.live="year" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-white/15 dark:bg-gray-800 dark:text-white">
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Bulan</label>
                    <select wire:model.live="month" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-white/15 dark:bg-gray-800 dark:text-white">
                        @foreach ($months as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.reports.income.csv', $exportParams) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    Download CSV (Excel)
                </a>
                <a
                    href="{{ route('admin.reports.income.pdf', $exportParams) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-teal-700"
                >
                    Download PDF
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Pemasukan Lunas</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($data['paid_total'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-400">{{ $data['paid_count'] }} invoice lunas</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Menunggu Verifikasi</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-600 dark:text-amber-400">
                    Rp {{ number_format($data['pending_total'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-400">Perlu dicek di menu Invoices</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Belum Lunas / Terlambat</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-rose-600 dark:text-rose-400">
                    Rp {{ number_format($data['unpaid_total'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-gray-400">Total piutang aktif</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Invoice</p>
                <p class="mt-2 text-2xl font-extrabold tabular-nums text-gray-900 dark:text-white">
                    {{ $data['invoice_count'] }}
                </p>
                <p class="mt-1 text-xs text-gray-400">Periode {{ $this->month !== '' ? $months[$this->month] : 'Jan–Des' }} {{ $this->year }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white">Grafik Pemasukan Lunas — {{ $this->year }}</h3>
            <div class="mt-5 grid grid-cols-12 items-end gap-2" style="height: 180px;">
                @foreach ($data['monthly_series'] as $row)
                    @php
                        $pct = $row['paid'] > 0 ? max(8, (int) round(($row['paid'] / $data['max_paid']) * 100)) : 3;
                    @endphp
                    <div class="flex h-full flex-col items-center justify-end gap-1.5" title="{{ $row['label'] }}: Rp {{ number_format($row['paid'], 0, ',', '.') }}">
                        <div
                            class="w-full rounded-t-md transition-all {{ $row['paid'] > 0 ? 'bg-teal-500 dark:bg-teal-400' : 'bg-gray-200 dark:bg-white/10' }}"
                            style="height: {{ $pct }}%;"
                        ></div>
                        <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ $row['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-white/10">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Rincian Transaksi (maks. 25 terbaru)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Invoice</th>
                            <th class="px-4 py-3">Penyewa</th>
                            <th class="px-4 py-3">Kamar</th>
                            <th class="px-4 py-3">Periode</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($data['transactions'] as $inv)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold">{{ $inv->invoice_number }}</td>
                                <td class="px-4 py-3">{{ $inv->lease?->tenant?->name ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $inv->lease?->room ? $inv->lease->room->property->name.' · '.$inv->lease->room->room_number : '-' }}</td>
                                <td class="px-4 py-3">{{ sprintf('%02d/%04d', $inv->period_month, $inv->period_year) }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                        {{ match($inv->status) {
                                            'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                            'pending_verification' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                                            'overdue' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                                            default => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
                                        } }}">
                                        {{ match($inv->status) {
                                            'paid' => 'Lunas',
                                            'pending_verification' => 'Verifikasi',
                                            'overdue' => 'Terlambat',
                                            'cancelled' => 'Dibatalkan',
                                            default => 'Belum Lunas',
                                        } }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">
                                    Rp {{ number_format($inv->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada data invoice pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>