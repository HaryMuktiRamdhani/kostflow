<?php

namespace App\Filament\Pages;

use App\Models\Invoice;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class IncomeReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Laporan Pemasukan';

    protected static ?string $title = 'Laporan Pemasukan Bulanan';

    protected string $view = 'filament.pages.income-report';

    public int $year;

    public string $month = '';

    public function mount(): void
    {
        $this->year = (int) now()->year;
    }

    public function getReportDataProperty(): array
    {
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $yearInvoices = Invoice::query()
            ->with(['lease.room.property', 'lease.tenant'])
            ->where('period_year', $this->year)
            ->get();

        $monthlySeries = [];
        $maxPaid = 1;

        for ($m = 1; $m <= 12; $m++) {
            $subset = $yearInvoices->where('period_month', $m);
            $paid = (int) $subset->where('status', 'paid')->sum('total_amount');
            $unpaid = (int) $subset->whereIn('status', ['unpaid', 'overdue', 'pending_verification'])->sum('total_amount');
            if ($paid > $maxPaid) {
                $maxPaid = $paid;
            }
            $monthlySeries[] = [
                'month' => $m,
                'label' => $monthNames[$m],
                'paid' => $paid,
                'unpaid' => $unpaid,
                'count' => $subset->count(),
            ];
        }

        $filtered = $this->month !== ''
            ? $yearInvoices->where('period_month', (int) $this->month)
            : $yearInvoices;

        return [
            'paid_total' => (int) $filtered->where('status', 'paid')->sum('total_amount'),
            'pending_total' => (int) $filtered->where('status', 'pending_verification')->sum('total_amount'),
            'unpaid_total' => (int) $filtered->whereIn('status', ['unpaid', 'overdue'])->sum('total_amount'),
            'invoice_count' => $filtered->count(),
            'paid_count' => $filtered->where('status', 'paid')->count(),
            'monthly_series' => $monthlySeries,
            'max_paid' => $maxPaid,
            'transactions' => $filtered->sortByDesc('id')->take(25)->values(),
        ];
    }
}