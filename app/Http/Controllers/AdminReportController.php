<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminReportController extends Controller
{
    public function exportCsv(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'owner', 'staff']), 403);

        try {
            $year = $this->resolveYear($request->query('year'));
            $month = $this->resolveMonth($request->query('month'));
            $status = $this->resolveStatus($request->query('status'));

            $invoices = $this->buildQuery($year, $month, $status)->get();

            $headersRow = [
                'No Invoice',
                'Periode',
                'Properti',
                'Kamar',
                'Penyewa',
                'Status',
                'Sewa Pokok (Rp)',
                'Utilitas (Rp)',
                'Denda (Rp)',
                'Diskon (Rp)',
                'Total (Rp)',
                'Jatuh Tempo',
                'Tanggal Lunas',
                'Catatan Admin',
            ];

            $lines = [];
            $lines[] = $this->toCsvLine($headersRow);

            $totalPaid = 0;
            $totalAll = 0;

            foreach ($invoices as $inv) {
                $latestPayment = $inv->payments?->sortByDesc('id')->first();
                $payload = is_array($latestPayment?->gateway_payload)
                    ? $latestPayment->gateway_payload
                    : [];
                $adminNote = (string) ($payload['admin_note'] ?? '');

                $amount = (int) ($inv->total_amount ?? 0);
                if ($inv->status === 'paid') {
                    $totalPaid += $amount;
                }
                $totalAll += $amount;

                $lines[] = $this->toCsvLine([
                    (string) $inv->invoice_number,
                    sprintf('%02d/%04d', (int) $inv->period_month, (int) $inv->period_year),
                    (string) ($inv->lease?->room?->property?->name ?? '-'),
                    (string) ($inv->lease?->room?->room_number ?? '-'),
                    (string) ($inv->lease?->tenant?->name ?? '-'),
                    $this->statusLabel((string) $inv->status),
                    (string) ((int) ($inv->base_amount ?? 0)),
                    (string) ((int) ($inv->utility_amount ?? 0)),
                    (string) ((int) ($inv->late_fee ?? 0)),
                    (string) ((int) ($inv->discount_amount ?? 0)),
                    (string) $amount,
                    $this->formatDate($inv->due_date, 'Y-m-d'),
                    $this->formatDate($inv->paid_at, 'Y-m-d H:i'),
                    $adminNote,
                ]);
            }

            $lines[] = '';
            $lines[] = $this->toCsvLine(['TOTAL SEMUA TAGIHAN', '', '', '', '', '', '', '', '', '', (string) $totalAll]);
            $lines[] = $this->toCsvLine(['TOTAL PEMASUKAN LUNAS', '', '', '', '', '', '', '', '', '', (string) $totalPaid]);

            // UTF-8 BOM supaya rapi dibuka langsung di Microsoft Excel
            $csvContent = "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";

            $periodLabel = $month ? sprintf('%04d-%02d', $year, $month) : (string) $year;
            $filename = "laporan-pemasukan-kostflow-{$periodLabel}.csv";

            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        } catch (Throwable $e) {
            Log::error('Export CSV Laporan Pemasukan gagal', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->with('error', 'Gagal export CSV. Silakan coba lagi atau periksa log server.');
        }
    }

    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyRole(['super_admin', 'owner', 'staff']), 403);

        try {
            $year = $this->resolveYear($request->query('year'));
            $month = $this->resolveMonth($request->query('month'));
            $status = $this->resolveStatus($request->query('status'));

            $invoices = $this->buildQuery($year, $month, $status)->get();

            $summary = [
                'paid' => (int) $invoices->where('status', 'paid')->sum('total_amount'),
                'pending_verification' => (int) $invoices->where('status', 'pending_verification')->sum('total_amount'),
                'unpaid_overdue' => (int) $invoices->whereIn('status', ['unpaid', 'overdue'])->sum('total_amount'),
                'count' => $invoices->count(),
                'paid_count' => $invoices->where('status', 'paid')->count(),
            ];

            $monthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];

            $periodTitle = $month
                ? ($monthNames[$month].' '.$year)
                : ('Tahun '.$year);

            $pdf = Pdf::loadView('pdf.income-report', [
                'invoices' => $invoices,
                'summary' => $summary,
                'periodTitle' => $periodTitle,
                'statusFilter' => $status,
                'generatedBy' => (string) $user->name,
                'generatedAt' => now('Asia/Jakarta')->format('d M Y H:i'),
            ])
                ->setPaper('a4', 'landscape')
                ->setOption('isRemoteEnabled', false)
                ->setOption('defaultFont', 'DejaVu Sans');

            $slug = $month ? sprintf('%04d-%02d', $year, $month) : (string) $year;

            return $pdf->download("laporan-pemasukan-kostflow-{$slug}.pdf");
        } catch (Throwable $e) {
            Log::error('Export PDF Laporan Pemasukan gagal', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->with('error', 'Gagal export PDF. Silakan coba lagi atau periksa log server.');
        }
    }

    private function buildQuery(int $year, ?int $month, string $status)
    {
        return Invoice::query()
            ->with([
                'lease' => fn ($q) => $q->withTrashed(),
                'lease.room' => fn ($q) => $q->withTrashed(),
                'lease.room.property' => fn ($q) => $q->withTrashed(),
                'lease.tenant',
                'payments',
            ])
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('id');
    }

    private function resolveYear(mixed $raw): int
    {
        $year = is_numeric($raw) ? (int) $raw : (int) now('Asia/Jakarta')->year;

        return ($year >= 2020 && $year <= 2100) ? $year : (int) now('Asia/Jakarta')->year;
    }

    private function resolveMonth(mixed $raw): ?int
    {
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return null;
        }

        $month = (int) $raw;

        return ($month >= 1 && $month <= 12) ? $month : null;
    }

    private function resolveStatus(mixed $raw): string
    {
        $allowed = ['all', 'paid', 'pending_verification', 'unpaid', 'overdue', 'cancelled'];
        $status = is_string($raw) ? $raw : 'all';

        return in_array($status, $allowed, true) ? $status : 'all';
    }

    private function formatDate(mixed $value, string $format): string
    {
        if (blank($value)) {
            return '-';
        }

        try {
            return Carbon::parse($value)->format($format);
        } catch (Throwable) {
            return '-';
        }
    }

    /**
     * Format 1 baris CSV sesuai RFC-4180 (tanpa fputcsv agar bebas deprecation di PHP 8.4).
     *
     * @param  array<int, string>  $fields
     */
    private function toCsvLine(array $fields): string
    {
        return implode(',', array_map(function (string $field): string {
            $clean = str_replace(["\r\n", "\r", "\n"], ' ', $field);

            return '"'.str_replace('"', '""', $clean).'"';
        }, $fields));
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'paid' => 'Lunas',
            'pending_verification' => 'Menunggu Verifikasi',
            'overdue' => 'Terlambat',
            'cancelled' => 'Dibatalkan',
            default => 'Belum Lunas',
        };
    }
}