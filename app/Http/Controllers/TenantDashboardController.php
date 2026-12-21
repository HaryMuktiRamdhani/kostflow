<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeLease = $user->leases()
            ->with([
                'room.property',
                'invoices' => fn ($query) => $query->orderByDesc('period_year')->orderByDesc('period_month'),
            ])
            ->whereIn('status', ['active', 'pending'])
            ->latest('start_date')
            ->first();

        $tickets = MaintenanceTicket::query()
            ->with('room.property')
            ->where('reported_by', $user->id)
            ->latest()
            ->get();

        return view('tenant.dashboard', [
            'user' => $user,
            'activeLease' => $activeLease,
            'invoices' => $activeLease?->invoices ?? collect(),
            'tickets' => $tickets,
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $user = $request->user();

        $activeLease = $user->leases()
            ->with('room')
            ->where('status', 'active')
            ->latest('start_date')
            ->first();

        if (! $activeLease) {
            return back()->with('error', 'Kamu belum memiliki kontrak sewa aktif untuk melaporkan kerusakan.');
        }

        $validated = $request->validate([
            'category' => ['required', 'in:listrik,air,ac,wifi,kebersihan,lainnya'],
            'priority' => ['required', 'in:low,medium,urgent'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        MaintenanceTicket::create([
            'organization_id' => $activeLease->organization_id,
            'room_id' => $activeLease->room_id,
            'reported_by' => $user->id,
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'status' => 'open',
            'repair_cost' => 0,
        ]);

        return back()->with('success', 'Laporan kerusakan berhasil dikirim! Pengelola akan segera menindaklanjuti.');
    }
}