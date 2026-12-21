<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Room;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KostFlowStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

        $revenueThisMonth = Invoice::where('status', 'paid')
            ->where('period_month', now()->month)
            ->where('period_year', now()->year)
            ->sum('total_amount');

        $outstandingInvoices = Invoice::whereIn('status', ['unpaid', 'overdue']);
        $outstandingTotal = (clone $outstandingInvoices)->sum('total_amount');
        $outstandingCount = (clone $outstandingInvoices)->count();

        $activeTickets = MaintenanceTicket::whereIn('status', ['open', 'in_progress'])->count();
        $urgentTickets = MaintenanceTicket::whereIn('status', ['open', 'in_progress'])
            ->where('priority', 'urgent')
            ->count();

        return [
            Stat::make('Okupansi Kamar', $occupancyRate.'%')
                ->description("{$occupiedRooms} dari {$totalRooms} kamar terisi")
                ->descriptionIcon('heroicon-m-home-modern')
                ->color($occupancyRate >= 70 ? 'success' : 'warning'),

            Stat::make('Pendapatan Bulan Ini', 'Rp '.number_format($revenueThisMonth, 0, ',', '.'))
                ->description('Dari invoice yang sudah lunas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            Stat::make('Tagihan Belum Lunas', 'Rp '.number_format($outstandingTotal, 0, ',', '.'))
                ->description("{$outstandingCount} invoice menunggu pembayaran")
                ->descriptionIcon('heroicon-m-clock')
                ->color($outstandingCount > 0 ? 'danger' : 'success'),

            Stat::make('Tiket Perbaikan Aktif', (string) $activeTickets)
                ->description($urgentTickets > 0 ? "{$urgentTickets} prioritas darurat" : 'Tidak ada yang darurat')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($urgentTickets > 0 ? 'danger' : 'info'),
        ];
    }
}