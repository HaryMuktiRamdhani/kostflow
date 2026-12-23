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

    <style>
        .kf-rep { display: flex; flex-direction: column; gap: 1.25rem; }
        .kf-rep-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.1);
            border-radius: 14px;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }
        .dark .kf-rep-card {
            background: #141923;
            border-color: rgba(255, 255, 255, 0.09);
            box-shadow: none;
        }
        .kf-rep-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
        }
        .kf-rep-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 0.75rem; }
        .kf-rep-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .dark .kf-rep-label { color: #94a3b8; }
        .kf-rep-select {
            min-width: 150px;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            font-weight: 500;
            border-radius: 10px;
            border: 1px solid rgba(15, 23, 42, 0.16);
            background: #f8fafc;
            color: #0f172a;
            outline: none;
        }
        .dark .kf-rep-select {
            background: #0d1017;
            border-color: rgba(255, 255, 255, 0.14);
            color: #f4f4f5;
        }
        .kf-rep-select:focus { border-color: #14b8a6; }
        .kf-rep-actions { display: flex; flex-wrap: wrap; gap: 0.6rem; }
        .kf-rep-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.55rem 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 10px;
            text-decoration: none;
            transition: transform 0.15s, background-color 0.2s, border-color 0.2s;
            cursor: pointer;
        }
        .kf-rep-btn:active { transform: scale(0.97); }
        .kf-rep-btn-csv {
            border: 1px solid rgba(15, 23, 42, 0.18);
            background: #f8fafc;
            color: #0f172a;
        }
        .kf-rep-btn-csv:hover { background: #e2e8f0; }
        .dark .kf-rep-btn-csv {
            border-color: rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.05);
            color: #e4e4e7;
        }
        .dark .kf-rep-btn-csv:hover { background: rgba(255, 255, 255, 0.1); }
        .kf-rep-btn-pdf {
            background: #0d9488;
            color: #ffffff;
            border: 1px solid #0d9488;
        }
        .kf-rep-btn-pdf:hover { background: #0f766e; }

        .kf-rep-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 640px) { .kf-rep-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .kf-rep-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .kf-rep-kpi-title { font-size: 0.78rem; font-weight: 600; color: #64748b; }
        .dark .kf-rep-kpi-title { color: #94a3b8; }
        .kf-rep-kpi-value {
            margin-top: 0.45rem;
            font-size: 1.55rem;
            font-weight: 800;
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
        }
        .dark .kf-rep-kpi-value { color: #f8fafc; }
        .kf-rep-green { color: #10b981 !important; }
        .kf-rep-amber { color: #f59e0b !important; }
        .kf-rep-rose { color: #f43f5e !important; }
        .kf-rep-kpi-sub { margin-top: 0.35rem; font-size: 0.74rem; color: #94a3b8; }

        .kf-rep-section-title { font-size: 0.95rem; font-weight: 700; color: #0f172a; }
        .dark .kf-rep-section-title { color: #f4f4f5; }
        .kf-rep-chart {
            margin-top: 1.25rem;
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 0.5rem;
            align-items: end;
            height: 210px;
            padding-top: 0.75rem;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        }
        .dark .kf-rep-chart { border-bottom-color: rgba(255, 255, 255, 0.08); }
        .kf-rep-bar-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 100%;
            gap: 0.45rem;
        }
        .kf-rep-bar-track {
            width: 100%;
            max-width: 44px;
            flex: 1;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .kf-rep-bar {
            width: 100%;
            border-radius: 6px 6px 2px 2px;
            background: rgba(148, 163, 184, 0.25);
            transition: opacity 0.2s, transform 0.2s;
        }
        .kf-rep-bar.active {
            background: linear-gradient(180deg, #2dd4bf 0%, #0d9488 100%);
        }
        .kf-rep-bar:hover { opacity: 0.85; transform: translateY(-2px); }
        .kf-rep-bar-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
            padding-bottom: 0.35rem;
        }
        .dark .kf-rep-bar-label { color: #94a3b8; }

        .kf-rep-table-wrap { overflow-x: auto; margin: -1.25rem; margin-top: 0.75rem; }
        .kf-rep-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; text-align: left; }
        .kf-rep-table th {
            padding: 0.7rem 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            background: #f8fafc;
            border-top: 1px solid rgba(15, 23, 42, 0.06);
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
            white-space: nowrap;
        }
        .dark .kf-rep-table th {
            color: #94a3b8;
            background: rgba(255, 255, 255, 0.03);
            border-color: rgba(255, 255, 255, 0.08);
        }
        .kf-rep-table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
            color: #1e293b;
            vertical-align: middle;
        }
        .dark .kf-rep-table td {
            color: #e4e4e7;
            border-bottom-color: rgba(255, 255, 255, 0.06);
        }
        .kf-rep-table tr:last-child td { border-bottom: none; }
        .kf-rep-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.76rem; font-weight: 700; }
        .kf-rep-right { text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
        .kf-rep-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .kf-badge-paid { background: rgba(16, 185, 129, 0.16); color: #059669; }
        .dark .kf-badge-paid { color: #34d399; }
        .kf-badge-pending { background: rgba(245, 158, 11, 0.18); color: #b45309; }
        .dark .kf-badge-pending { color: #fbbf24; }
        .kf-badge-overdue { background: rgba(244, 63, 94, 0.18); color: #be123c; }
        .dark .kf-badge-overdue { color: #fb7185; }
        .kf-badge-default { background: rgba(148, 163, 184, 0.18); color: #475569; }
        .dark .kf-badge-default { color: #cbd5e1; }
    </style>

    <div class="kf-rep">
        {{-- Filter & Tombol Export --}}
        <div class="kf-rep-card kf-rep-toolbar">
            <div class="kf-rep-filters">
                <div>
                    <label class="kf-rep-label">Tahun</label>
                    <select wire:model.live="year" class="kf-rep-select">
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="kf-rep-label">Bulan</label>
                    <select wire:model.live="month" class="kf-rep-select">
                        @foreach ($months as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="kf-rep-actions">
                <a href="{{ route('admin.reports.income.csv', $exportParams) }}" class="kf-rep-btn kf-rep-btn-csv">
                    ⬇ Download CSV (Excel)
                </a>
                <a href="{{ route('admin.reports.income.pdf', $exportParams) }}" class="kf-rep-btn kf-rep-btn-pdf">
                    ⬇ Download PDF
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="kf-rep-kpi-grid">
            <div class="kf-rep-card">
                <div class="kf-rep-kpi-title">Pemasukan Lunas</div>
                <div class="kf-rep-kpi-value kf-rep-green">Rp {{ number_format($data['paid_total'], 0, ',', '.') }}</div>
                <div class="kf-rep-kpi-sub">{{ $data['paid_count'] }} invoice lunas</div>
            </div>

            <div class="kf-rep-card">
                <div class="kf-rep-kpi-title">Menunggu Verifikasi</div>
                <div class="kf-rep-kpi-value kf-rep-amber">Rp {{ number_format($data['pending_total'], 0, ',', '.') }}</div>
                <div class="kf-rep-kpi-sub">Perlu dicek di menu Invoices</div>
            </div>

            <div class="kf-rep-card">
                <div class="kf-rep-kpi-title">Belum Lunas / Terlambat</div>
                <div class="kf-rep-kpi-value kf-rep-rose">Rp {{ number_format($data['unpaid_total'], 0, ',', '.') }}</div>
                <div class="kf-rep-kpi-sub">Total piutang aktif</div>
            </div>

            <div class="kf-rep-card">
                <div class="kf-rep-kpi-title">Total Invoice</div>
                <div class="kf-rep-kpi-value">{{ $data['invoice_count'] }}</div>
                <div class="kf-rep-kpi-sub">Periode {{ $this->month !== '' ? $months[$this->month] : 'Jan–Des' }} {{ $this->year }}</div>
            </div>
        </div>

        {{-- Grafik Batang 12 Bulan --}}
        <div class="kf-rep-card">
            <div class="kf-rep-section-title">Grafik Pemasukan Lunas — {{ $this->year }}</div>
            <div class="kf-rep-chart">
                @foreach ($data['monthly_series'] as $row)
                    @php
                        $pct = $row['paid'] > 0 ? max(10, (int) round(($row['paid'] / $data['max_paid']) * 100)) : 4;
                    @endphp
                    <div class="kf-rep-bar-col" title="{{ $row['label'] }} {{ $this->year }}: Rp {{ number_format($row['paid'], 0, ',', '.') }}">
                        <div class="kf-rep-bar-track">
                            <div
                                class="kf-rep-bar {{ $row['paid'] > 0 ? 'active' : '' }}"
                                style="height: {{ $pct }}%;"
                            ></div>
                        </div>
                        <span class="kf-rep-bar-label">{{ $row['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tabel Rincian Transaksi --}}
        <div class="kf-rep-card">
            <div class="kf-rep-section-title">Rincian Transaksi (maks. 25 terbaru)</div>
            <div class="kf-rep-table-wrap">
                <table class="kf-rep-table">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Penyewa</th>
                            <th>Kamar</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th class="kf-rep-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['transactions'] as $inv)
                            @php
                                $badgeClass = match($inv->status) {
                                    'paid' => 'kf-badge-paid',
                                    'pending_verification' => 'kf-badge-pending',
                                    'overdue' => 'kf-badge-overdue',
                                    default => 'kf-badge-default',
                                };
                                $badgeText = match($inv->status) {
                                    'paid' => 'Lunas',
                                    'pending_verification' => 'Verifikasi',
                                    'overdue' => 'Terlambat',
                                    'cancelled' => 'Dibatalkan',
                                    default => 'Belum Lunas',
                                };
                            @endphp
                            <tr>
                                <td class="kf-rep-mono">{{ $inv->invoice_number }}</td>
                                <td>{{ $inv->lease?->tenant?->name ?? '-' }}</td>
                                <td>{{ $inv->lease?->room ? $inv->lease->room->property->name.' · '.$inv->lease->room->room_number : '-' }}</td>
                                <td>{{ sprintf('%02d/%04d', $inv->period_month, $inv->period_year) }}</td>
                                <td><span class="kf-rep-badge {{ $badgeClass }}">{{ $badgeText }}</span></td>
                                <td class="kf-rep-right">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center; padding: 2rem; color: #94a3b8;">Belum ada data invoice pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>