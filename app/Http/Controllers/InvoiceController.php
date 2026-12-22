<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function downloadPdf(Request $request, Invoice $invoice): Response
    {
        $user = $request->user();
        $isOwnerOrAdmin = $user->hasAnyRole(['super_admin', 'owner', 'staff']);
        $isTenantOwner = $invoice->lease->tenant_id === $user->id;

        abort_unless($isOwnerOrAdmin || $isTenantOwner, 403);

        $invoice->load(['organization', 'lease.room.property', 'lease.tenant', 'payments']);

        $verifyUrl = route('invoices.verify', $invoice->invoice_number);

        $renderer = new ImageRenderer(
            new RendererStyle(92, 0),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = base64_encode($writer->writeString($verifyUrl));

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'qrSvg' => $qrSvg,
            'verifyUrl' => $verifyUrl,
        ])->setPaper('a4');

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    /**
     * Simulasi pembayaran sandbox yang idempotent (anti double payment).
     */
    public function simulatePay(Request $request, Invoice $invoice): RedirectResponse
    {
        $user = $request->user();
        abort_unless($invoice->lease->tenant_id === $user->id, 403);

        if ($invoice->status === 'paid') {
            return back()->with('success', 'Invoice ini sudah lunas sebelumnya (tidak ada penagihan ganda).');
        }

        $method = $request->validate([
            'method' => ['required', 'in:qris,va,transfer'],
        ])['method'];

        $externalRef = 'SANDBOX-'.$invoice->invoice_number;

        DB::transaction(function () use ($invoice, $method, $externalRef) {
            Payment::firstOrCreate(
                ['external_ref' => $externalRef],
                [
                    'invoice_id' => $invoice->id,
                    'method' => $method,
                    'amount' => $invoice->total_amount,
                    'status' => 'settled',
                    'paid_at' => now(),
                    'gateway_payload' => ['mode' => 'sandbox_simulation', 'channel' => $method],
                ]
            );

            $invoice->update([
                'status' => 'paid',
                'paid_at' => $invoice->paid_at ?? now(),
            ]);
        });

        return back()->with('success', "Pembayaran {$invoice->invoice_number} via ".strtoupper($method).' berhasil! Kwitansi PDF siap diunduh.');
    }

    /**
     * Halaman publik verifikasi keaslian invoice dari scan QR Code.
     */
    public function verify(string $invoiceNumber): View
    {
        $invoice = Invoice::query()
            ->with(['organization', 'lease.room.property', 'lease.tenant'])
            ->where('invoice_number', $invoiceNumber)
            ->first();

        return view('invoices.verify', [
            'invoice' => $invoice,
            'invoiceNumber' => $invoiceNumber,
        ]);
    }
}