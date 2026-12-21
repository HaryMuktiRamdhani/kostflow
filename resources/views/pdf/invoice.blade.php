<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; margin: 0; padding: 28px; }
        .row { width: 100%; border-collapse: collapse; }
        .brand { font-size: 22px; font-weight: bold; color: #0f766e; }
        .muted { color: #6b7280; font-size: 11px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
        .paid { background: #d1fae5; color: #065f46; }
        .unpaid { background: #e0f2fe; color: #075985; }
        .overdue { background: #ffe4e6; color: #9f1239; }
        .divider { border-top: 1px solid #e5e7eb; margin: 18px 0; }
        .items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .items th { text-align: left; background: #f3f4f6; padding: 9px 10px; font-size: 11px; color: #374151; border-bottom: 1px solid #e5e7eb; }
        .items td { padding: 10px; border-bottom: 1px solid #f3f4f6; }
        .right { text-align: right; }
        .total-row td { font-size: 14px; font-weight: bold; color: #0f766e; border-top: 2px solid #0f766e; border-bottom: none; padding-top: 12px; }
        .footer { margin-top: 32px; border-top: 1px dashed #d1d5db; padding-top: 14px; }
    </style>
</head>
<body>
    <table class="row">
        <tr>
            <td>
                <div class="brand">KostFlow</div>
                <div class="muted">{{ $invoice->organization->name }}</div>
                <div class="muted">{{ $invoice->lease->room->property->name }} — {{ $invoice->lease->room->property->address }}</div>
            </td>
            <td class="right" style="vertical-align: top;">
                <div style="font-size: 16px; font-weight: bold;">{{ $invoice->invoice_number }}</div>
                <div class="muted" style="margin-top: 3px;">Jatuh Tempo: {{ $invoice->due_date->format('d M Y') }}</div>
                <div style="margin-top: 6px;">
                    @if ($invoice->status === 'paid')
                        <span class="badge paid">LUNAS</span>
                    @elseif ($invoice->status === 'overdue')
                        <span class="badge overdue">TERLAMBAT</span>
                    @else
                        <span class="badge unpaid">BELUM LUNAS</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table class="row">
        <tr>
            <td>
                <div class="muted">DITAGIHKAN KEPADA</div>
                <div style="font-weight: bold; font-size: 13px; margin-top: 2px;">{{ $invoice->lease->tenant->name }}</div>
                <div class="muted">{{ $invoice->lease->tenant->email }}</div>
            </td>
            <td class="right">
                <div class="muted">DETAIL KAMAR</div>
                <div style="font-weight: bold; margin-top: 2px;">Kamar {{ $invoice->lease->room->room_number }} (Lt. {{ $invoice->lease->room->floor }})</div>
                <div class="muted">Periode: {{ $invoice->period_month }}/{{ $invoice->period_year }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Deskripsi</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Sewa Kamar Bulanan</td>
                <td class="right">Rp {{ number_format($invoice->base_amount, 0, ',', '.') }}</td>
            </tr>
            @if ($invoice->utility_amount > 0)
                <tr>
                    <td>Biaya Utilitas (Listrik / Air)</td>
                    <td class="right">Rp {{ number_format($invoice->utility_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if ($invoice->late_fee > 0)
                <tr>
                    <td>Denda Keterlambatan</td>
                    <td class="right">Rp {{ number_format($invoice->late_fee, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if ($invoice->discount_amount > 0)
                <tr>
                    <td>Diskon / Potongan</td>
                    <td class="right">- Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td>Total Tagihan</td>
                <td class="right">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <table class="row">
            <tr>
                <td style="width: 105px; vertical-align: middle;">
                    <img src="data:image/svg+xml;base64,{{ $qrSvg }}" width="86" height="86" alt="QR Verifikasi">
                </td>
                <td style="vertical-align: middle;">
                    <div style="font-weight: bold; font-size: 11.5px;">Verifikasi Keaslian Dokumen</div>
                    <div class="muted" style="margin-top: 2px;">Scan QR Code di samping atau kunjungi:<br>{{ $verifyUrl }}</div>
                    @if ($invoice->paid_at)
                        <div class="muted" style="margin-top: 4px; color: #065f46;">Dibayar pada: {{ $invoice->paid_at->format('d M Y H:i') }} WIB</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>