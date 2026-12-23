<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        $years = collect(range((int) now()->year + 1, 2024))
            ->mapWithKeys(fn ($y) => [$y => (string) $y])
            ->all();

        $months = [
            '' => 'Semua Bulan (1 Tahun Penuh)',
            '1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April',
            '5' => 'Mei', '6' => 'Juni', '7' => 'Juli', '8' => 'Agustus',
            '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $statuses = [
            'all' => 'Semua Status',
            'paid' => 'Lunas',
            'pending_verification' => 'Menunggu Verifikasi',
            'unpaid' => 'Belum Lunas',
            'overdue' => 'Terlambat',
            'cancelled' => 'Dibatalkan',
        ];

        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->modalHeading('Export Laporan Pemasukan (CSV / Excel)')
                ->modalSubmitActionLabel('Download CSV')
                ->form([
                    Select::make('year')->label('Tahun')->options($years)->default((int) now()->year)->required(),
                    Select::make('month')->label('Bulan')->options($months)->default(''),
                    Select::make('status')->label('Status')->options($statuses)->default('all')->required(),
                ])
                ->action(function (array $data) {
                    $params = array_filter([
                        'year' => $data['year'],
                        'month' => $data['month'] ?: null,
                        'status' => $data['status'],
                    ], fn ($v) => ! is_null($v));

                    return redirect()->to(route('admin.reports.income.csv', $params));
                }),

            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->modalHeading('Export Laporan Pemasukan (PDF)')
                ->modalSubmitActionLabel('Download PDF')
                ->form([
                    Select::make('year')->label('Tahun')->options($years)->default((int) now()->year)->required(),
                    Select::make('month')->label('Bulan')->options($months)->default(''),
                    Select::make('status')->label('Status')->options($statuses)->default('all')->required(),
                ])
                ->action(function (array $data) {
                    $params = array_filter([
                        'year' => $data['year'],
                        'month' => $data['month'] ?: null,
                        'status' => $data['status'],
                    ], fn ($v) => ! is_null($v));

                    return redirect()->to(route('admin.reports.income.pdf', $params));
                }),

            CreateAction::make(),
        ];
    }
}