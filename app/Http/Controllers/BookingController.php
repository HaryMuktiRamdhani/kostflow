<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BookingController extends Controller
{
    public function store(Request $request, Room $room): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'owner', 'staff'])) {
            return back()->with('error', 'Akun pengelola tidak dapat mengajukan sewa kamar.');
        }

        $today = now('Asia/Jakarta')->toDateString();
        $maxDate = now('Asia/Jakarta')->addDays(30)->toDateString();

        $validated = $request->validate([
            'start_date' => ['required', 'date', "after_or_equal:{$today}", "before_or_equal:{$maxDate}"],
            'whatsapp' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'start_date.required' => 'Pilih tanggal mulai masuk.',
            'start_date.after_or_equal' => 'Tanggal mulai masuk tidak boleh di masa lalu.',
            'start_date.before_or_equal' => 'Tanggal mulai masuk maksimal 30 hari dari hari ini.',
            'whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid (gunakan angka 9–20 digit).',
        ]);

        $result = DB::transaction(function () use ($user, $room, $validated) {
            $hasOpenLease = $user->leases()
                ->whereIn('status', ['active', 'pending'])
                ->lockForUpdate()
                ->exists();

            if ($hasOpenLease) {
                return [
                    'ok' => false,
                    'message' => 'Kamu sudah memiliki pengajuan atau kontrak sewa yang aktif.',
                ];
            }

            $lockedRoom = Room::query()
                ->with('property.organization')
                ->whereKey($room->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRoom->status !== 'available') {
                return [
                    'ok' => false,
                    'message' => 'Maaf, Kamar '.$lockedRoom->room_number.' sudah tidak tersedia.',
                ];
            }

            $now = now('Asia/Jakarta');
            $startDate = Carbon::parse($validated['start_date'], 'Asia/Jakarta')->startOfDay();
            $expiresAt = $now->copy()->addHours(24);
            $monthlyRent = (int) $lockedRoom->monthly_price;
            $depositAmount = (int) ($lockedRoom->deposit_amount ?? 0);
            $firstTotal = $monthlyRent + $depositAmount;

            $noteParts = ['WA: '.trim($validated['whatsapp'])];
            if (! empty(trim((string) ($validated['notes'] ?? '')))) {
                $noteParts[] = 'Catatan: '.trim($validated['notes']);
            }

            $lease = Lease::create([
                'organization_id' => $lockedRoom->property->organization_id,
                'room_id' => $lockedRoom->id,
                'tenant_id' => $user->id,
                'start_date' => $startDate->toDateString(),
                'monthly_rent' => $monthlyRent,
                'deposit_amount' => $depositAmount,
                'billing_day' => min($startDate->day, 28),
                'status' => 'pending',
                'booking_expires_at' => $expiresAt,
                'notes' => implode(' | ', $noteParts),
            ]);

            $lockedRoom->update([
                'status' => 'booked',
            ]);

            $invoice = Invoice::create([
                'organization_id' => $lease->organization_id,
                'lease_id' => $lease->id,
                'invoice_number' => sprintf('INV-%d%02d-B%s-%d', $startDate->year, $startDate->month, $lockedRoom->room_number, $lease->id),
                'period_month' => $startDate->month,
                'period_year' => $startDate->year,
                'base_amount' => $firstTotal,
                'utility_amount' => 0,
                'late_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $firstTotal,
                'due_date' => $expiresAt->toDateString(),
                'status' => 'unpaid',
            ]);

            return [
                'ok' => true,
                'lease' => $lease->load(['room.property', 'tenant']),
                'invoice' => $invoice,
                'message' => 'Pengajuan sewa Kamar '.$lockedRoom->room_number.' berhasil! Invoice '.$invoice->invoice_number.' telah dibuat — silakan selesaikan dalam 24 jam.',
            ];
        });

        if (! $result['ok']) {
            return redirect()->route('dashboard')->with('error', $result['message']);
        }

        $lease = $result['lease'];
        $invoice = $result['invoice'];

        // Kirim notifikasi email ke penyewa & owner secara aman (tidak membatalkan transaksi jika email gagal)
        try {
            $user->notify(new BookingStatusNotification('tenant_booking_created', $lease, $invoice));
        } catch (Throwable $e) {
            report($e);
        }

        try {
            $owners = User::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['owner', 'super_admin']))
                ->get();

            foreach ($owners as $owner) {
                $owner->notify(new BookingStatusNotification('owner_new_booking', $lease, $invoice));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return redirect()->route('dashboard')->with('success', $result['message']);
    }

    public function cancel(Request $request, Lease $lease): RedirectResponse
    {
        $user = $request->user();

        if ($lease->tenant_id !== $user->id) {
            abort(403, 'Kamu tidak berhak membatalkan pengajuan sewa ini.');
        }

        $cancelled = DB::transaction(function () use ($lease) {
            $lockedLease = Lease::query()
                ->with('room')
                ->whereKey($lease->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLease->status !== 'pending') {
                return false;
            }

            $lockedLease->update([
                'status' => 'cancelled',
                'booking_expires_at' => null,
            ]);

            $lockedLease->invoices()
                ->whereIn('status', ['unpaid', 'overdue', 'pending_verification'])
                ->update(['status' => 'cancelled']);

            if ($lockedLease->room && $lockedLease->room->status === 'booked') {
                $lockedLease->room->update(['status' => 'available']);
            }

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Hanya pengajuan berstatus menunggu yang dapat dibatalkan.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Pengajuan sewa berhasil dibatalkan. Kamar telah dikembalikan ke status tersedia.');
    }
}