<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pemasukan — {{ $periodTitle }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #18181b; }
        .header { border-bottom: 2px solid #0d9488; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: bold; color: #0d9488; }
        .meta { font-size: 9.5px; color: #52525b; margin-top: 3px; }
        table.kpi { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.kpi td { width: 25%; border: 1px solid #e4e4e7; background: #f8fafc; padding: 8px 10px; vertical-align: top; }
        .kpi-label { font-size: 8.5px; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #0f172a; color: #ffffff; font-size: 8.5px; text-transform: uppercase; padding: 6px 5px; text-align: left; border: 1px solid #0f172a; }
        table.data td { border: 1px solid #e4e4e7; padding: 5px; font-size: 9px; vertical-align: top; }
        .right { text-align: right; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #71717a; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">KostFlow — Laporan Pemasukan</div>
        <div class="meta">
            Periode: <strong>{{ $periodTitle }}</strong> |
            Dicetak oleh: {{ $generatedBy }} |
            Tanggal cetak: {{ $generatedAt }} WIB
        </div>
    </div>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Pemasukan Lunas</div>
                <div class="kpi-val" style="color: #059669;">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Menunggu Verifikasi</div>
                <div class="kpi-val" style="color: #d97706;">Rp {{ number_format($summary['pending_verification'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Belum Lunas / Terlambat</div>
                <div class="kpi-val" style="color: #e11d48;">Rp {{ number_format($summary['unpaid_overdue'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Jumlah Invoice</div>
                <div class="kpi-val">{{ $summary['count'] }} ({{ $summary['paid_count'] }} lunas)</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Periode</th>
                <th>Properti &amp; Kamar</th>
                <th>Penyewa</th>
                <th>Status</th>
                <th>Jatuh Tempo</th>
                <th>Tgl. Lunas</th>
                <th class="right">Total (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $inv)
                <tr>
                    <td>{{ $inv->invoice_number }}</td>
                    <td>{{ sprintf('%02d/%04d', (int) $inv->period_month, (int) $inv->period_year) }}</td>
                    <td>{{ $inv->lease?->room ? ($inv->lease->room->property?->name ?? '-').' - '.$inv->lease->room->room_number : '-' }}</td>
                    <td>{{ $inv->lease?->tenant?->name ?? '-' }}</td>
                    <td>
                        {{ match($inv->status) {
                            'paid' => 'Lunas',
                            'pending_verification' => 'Verifikasi',
                            'overdue' => 'Terlambat',
                            'cancelled' => 'Dibatalkan',
                            default => 'Belum Lunas',
                        } }}
                    </td>
                    <td>{{ $inv->due_date ? \Illuminate\Support\Carbon::parse($inv->due_date)->format('d/m/Y') : '-' }}</td>
                    <td>{{ $inv->paid_at ? \Illuminate\Support\Carbon::parse($inv->paid_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td class="right">{{ number_format((int) $inv->total_amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 16px; color: #71717a;">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem KostFlow.
    </div>
</body>
</html>