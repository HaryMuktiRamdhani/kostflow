<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Lease;
use App\Notifications\BookingStatusNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RunKostFlowBilling extends Command
{
    protected $signature = 'kostflow:billing {--late-fee=20000 : Nominal denda keterlambatan per hari (Rupiah)}';

    protected $description = 'Generate invoice bulanan otomatis, hitung denda keterlambatan, dan batalkan booking kedaluwarsa';

    public function handle(): int
    {
        $now = now('Asia/Jakarta');
        $month = $now->month;
        $year = $now->year;
        $dailyLateFee = max(0, (int) $this->option('late-fee'));

        $generatedCount = 0;
        $overdueCount = 0;
        $expiredCount = 0;

        // 1. Auto-generate invoice bulanan untuk kontrak aktif
        $activeLeases = Lease::with('room')->where('status', 'active')->get();

        foreach ($activeLeases as $lease) {
            $exists = Invoice::where('lease_id', $lease->id)
                ->where('period_month', $month)
                ->where('period_year', $year)
                ->exists();

            if ($exists) {
                continue;
            }

            $dueDay = min(max((int) $lease->billing_day, 1), $now->daysInMonth);
            $dueDate = $now->copy()->setDay($dueDay)->startOfDay();
            $roomNumber = $lease->room?->room_number ?? $lease->room_id;

            Invoice::create([
                'organization_id' => $lease->organization_id,
                'lease_id' => $lease->id,
                'invoice_number' => sprintf('INV-%d%02d-%s-%d', $year, $month, $roomNumber, $lease->id),
                'period_month' => $month,
                'period_year' => $year,
                'base_amount' => $lease->monthly_rent,
                'utility_amount' => 0,
                'late_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $lease->monthly_rent,
                'due_date' => $dueDate,
                'status' => 'unpaid',
            ]);

            $generatedCount++;
        }

        // 2. Tandai invoice terlambat & hitung denda harian
        $lateInvoices = Invoice::whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', '<', $now->toDateString())
            ->get();

        foreach ($lateInvoices as $invoice) {
            $daysLate = (int) $invoice->due_date->startOfDay()->diffInDays($now->copy()->startOfDay());
            $lateFee = $daysLate * $dailyLateFee;
            $totalAmount = max(0, $invoice->base_amount + $invoice->utility_amount + $lateFee - $invoice->discount_amount);

            $invoice->update([
                'status' => 'overdue',
                'late_fee' => $lateFee,
                'total_amount' => $totalAmount,
            ]);

            $overdueCount++;
        }

        // 3. Auto-expire booking pending yang melewati batas waktu
        $expiredLeases = Lease::with(['room.property', 'tenant'])
            ->where('status', 'pending')
            ->whereNotNull('booking_expires_at')
            ->where('booking_expires_at', '<', $now)
            ->get();

        foreach ($expiredLeases as $lease) {
            DB::transaction(function () use ($lease) {
                $lease->update([
                    'status' => 'cancelled',
                    'booking_expires_at' => null,
                ]);

                $lease->invoices()
                    ->whereIn('status', ['unpaid', 'overdue', 'pending_verification'])
                    ->update(['status' => 'cancelled']);

                if ($lease->room && $lease->room->status === 'booked') {
                    $lease->room->update(['status' => 'available']);
                }
            });

            try {
                $lease->tenant?->notify(new BookingStatusNotification('tenant_booking_expired', $lease));
            } catch (Throwable $e) {
                report($e);
            }

            $expiredCount++;
        }

        $this->info("KostFlow billing selesai: {$generatedCount} invoice baru, {$overdueCount} overdue diperbarui, {$expiredCount} booking kedaluwarsa.");

        return self::SUCCESS;
    }
}