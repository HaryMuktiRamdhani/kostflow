<?php

namespace App\Http\Controllers;

use App\Models\Lease;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function store(Request $request, Room $room): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'owner', 'staff'])) {
            return back()->with('error', 'Akun pengelola tidak dapat mengajukan sewa kamar.');
        }

        $result = DB::transaction(function () use ($user, $room) {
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
                ->with('property')
                ->whereKey($room->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRoom->status !== 'available') {
                return [
                    'ok' => false,
                    'message' => 'Maaf, kamar '.$lockedRoom->room_number.' sudah tidak tersedia.',
                ];
            }

            Lease::create([
                'organization_id' => $lockedRoom->property->organization_id,
                'room_id' => $lockedRoom->id,
                'tenant_id' => $user->id,
                'start_date' => now('Asia/Jakarta')->toDateString(),
                'monthly_rent' => (int) $lockedRoom->monthly_price,
                'deposit_amount' => (int) ($lockedRoom->deposit_amount ?? 0),
                'status' => 'pending',
                'booking_expires_at' => now('Asia/Jakarta')->addHours(24),
            ]);

            $lockedRoom->update([
                'status' => 'booked',
            ]);

            return [
                'ok' => true,
                'message' => 'Pengajuan sewa Kamar '.$lockedRoom->room_number.' berhasil! Kamar ditahan selama 24 jam menunggu konfirmasi pengelola.',
            ];
        });

        if (! $result['ok']) {
            return redirect()->route('dashboard')->with('error', $result['message']);
        }

        return redirect()->route('dashboard')->with('success', $result['message']);
    }
}