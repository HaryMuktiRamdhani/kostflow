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
        $today = $now->toDateString();
        $month = $now->month;
        $year = $now->year;
        $dailyLateFee = max(0, (int) $this->option('late-fee'));

        $generatedCount = 0;
        $overdueCount = 0;
        $expiredCount = 0;

        // 1. Auto-generate invoice bulanan untuk kontrak aktif yang sudah dimulai
        $activeLeases = Lease::with('room')
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $today)
            ->get();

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

        // 2. Tandai invoice terlambat & hitung denda harian (lewati kontrak yang belum mulai)
        $lateInvoices = Invoice::with('lease')
            ->whereIn('status', ['unpaid', 'overdue'])
            ->whereDate('due_date', '<', $today)
            ->whereHas('lease', fn ($q) => $q->whereDate('start_date', '<=', $today))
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

        // 3. Auto-expire booking pending yang melewati batas waktu (kecuali sudah ada bukti transfer pending_verification)
        $expiredLeases = Lease::with(['room.property', 'tenant'])
            ->where('status', 'pending')
            ->whereNotNull('booking_expires_at')
            ->where('booking_expires_at', '<', $now)
            ->whereDoesntHave('invoices', fn ($q) => $q->where('status', 'pending_verification'))
            ->get();

        foreach ($expiredLeases as $lease) {
            $wasExpired = DB::transaction(function () use ($lease) {
                $lockedLease = Lease::with('room')
                    ->whereKey($lease->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedLease || $lockedLease->status !== 'pending') {
                    return false;
                }

                // Cek ulang di dalam transaksi untuk mencegah race condition saat penyewa baru upload bukti
                if ($lockedLease->invoices()->where('status', 'pending_verification')->exists()) {
                    return false;
                }

                $lockedLease->update([
                    'status' => 'cancelled',
                    'booking_expires_at' => null,
                ]);

                $lockedLease->invoices()
                    ->whereIn('status', ['unpaid', 'overdue'])
                    ->update(['status' => 'cancelled']);

                if ($lockedLease->room && $lockedLease->room->status === 'booked') {
                    $lockedLease->room->update(['status' => 'available']);
                }

                return true;
            });

            if (! $wasExpired) {
                continue;
            }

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