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
                'invoices' => fn ($query) => $query
                    ->with('payments')
                    ->orderByDesc('period_year')
                    ->orderByDesc('period_month')
                    ->orderByDesc('id'),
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

    public function invoices(Request $request): View
    {
        $user = $request->user();

        $activeLease = $user->leases()
            ->with([
                'room.property',
                'invoices' => fn ($query) => $query
                    ->with('payments')
                    ->orderByDesc('period_year')
                    ->orderByDesc('period_month')
                    ->orderByDesc('id'),
            ])
            ->whereIn('status', ['active', 'pending'])
            ->latest('start_date')
            ->first();

        $invoices = $activeLease?->invoices ?? collect();

        $summary = [
            'paid' => (int) $invoices->where('status', 'paid')->sum('total_amount'),
            'pending_verification' => (int) $invoices->where('status', 'pending_verification')->sum('total_amount'),
            'unpaid_overdue' => (int) $invoices->whereIn('status', ['unpaid', 'overdue'])->sum('total_amount'),
            'paid_count' => $invoices->where('status', 'paid')->count(),
            'pending_count' => $invoices->where('status', 'pending_verification')->count(),
            'unpaid_count' => $invoices->whereIn('status', ['unpaid', 'overdue'])->count(),
        ];

        return view('tenant.invoices', [
            'user' => $user,
            'activeLease' => $activeLease,
            'invoices' => $invoices,
            'summary' => $summary,
        ]);
    }

    public function tickets(Request $request): View
    {
        $user = $request->user();

        $activeLease = $user->leases()
            ->with('room.property')
            ->whereIn('status', ['active', 'pending'])
            ->latest('start_date')
            ->first();

        $tickets = MaintenanceTicket::query()
            ->with('room.property')
            ->where('reported_by', $user->id)
            ->latest()
            ->get();

        $summary = [
            'total' => $tickets->count(),
            'open' => $tickets->where('status', 'open')->count(),
            'in_progress' => $tickets->where('status', 'in_progress')->count(),
            'resolved' => $tickets->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('tenant.tickets', [
            'user' => $user,
            'activeLease' => $activeLease,
            'tickets' => $tickets,
            'summary' => $summary,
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
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'category.required' => 'Kategori kerusakan wajib dipilih.',
            'priority.required' => 'Tingkat prioritas wajib dipilih.',
            'title.required' => 'Judul keluhan wajib diisi.',
            'title.min' => 'Judul keluhan minimal 5 karakter.',
            'description.required' => 'Deskripsi detail wajib diisi.',
            'description.min' => 'Deskripsi kerusakan minimal 10 karakter agar pengelola mudah memahami.',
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