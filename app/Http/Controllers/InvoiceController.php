<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentStatusNotification;
use App\Services\ImageCompressor;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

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
     * Upload bukti transfer manual oleh penyewa (mendukung upload ulang jika ditolak / revisi sebelum diverifikasi).
     */
    public function uploadProof(Request $request, Invoice $invoice, ImageCompressor $compressor): RedirectResponse
    {
        $user = $request->user();
        abort_unless($invoice->lease->tenant_id === $user->id, 403);

        if ($invoice->status === 'paid') {
            return back()->with('error', 'Tagihan ini sudah lunas dan tidak perlu unggah bukti transfer lagi.');
        }

        if ($invoice->status === 'cancelled') {
            return back()->with('error', 'Tagihan ini sudah dibatalkan.');
        }

        $validated = $request->validate([
            'sender_bank' => ['required', 'string', 'max:60'],
            'sender_name' => ['required', 'string', 'min:3', 'max:100'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'transfer_amount' => ['required', 'integer', 'min:1000'],
            'tenant_note' => ['nullable', 'string', 'max:400'],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'confirm_accuracy' => ['accepted'],
        ], [
            'sender_bank.required' => 'Bank pengirim wajib dipilih atau diisi.',
            'sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'sender_name.min' => 'Nama pengirim minimal 3 karakter.',
            'transfer_date.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
            'transfer_amount.min' => 'Nominal transfer tidak valid.',
            'proof_file.required' => 'File bukti transfer wajib diunggah.',
            'proof_file.mimes' => 'Bukti transfer harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof_file.max' => 'Ukuran file bukti transfer maksimal 4 MB.',
            'confirm_accuracy.accepted' => 'Centang pernyataan konfirmasi keaslian bukti transfer.',
        ]);

        $file = $request->file('proof_file');
        $path = $compressor->storeProof($file, 'payment-proofs/'.$invoice->organization_id);

        $payment = DB::transaction(function () use ($invoice, $validated, $file, $path, $user) {
            $lockedInvoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'paid') {
                return null;
            }

            // Jika penyewa mengganti bukti yang masih pending, tandai yang lama sebagai expired.
            $previousPending = $lockedInvoice->payments()
                ->where('status', 'pending')
                ->get();

            foreach ($previousPending as $old) {
                $oldPayload = $old->gateway_payload ?? [];
                $oldPayload['superseded_at'] = now()->toDateTimeString();
                $old->update([
                    'status' => 'expired',
                    'gateway_payload' => $oldPayload,
                ]);
            }

            $created = Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'method' => 'transfer',
                'amount' => (int) $validated['transfer_amount'],
                'external_ref' => 'TRF-'.$lockedInvoice->invoice_number.'-'.strtoupper(Str::random(6)),
                'status' => 'pending',
                'proof_path' => $path,
                'gateway_payload' => [
                    'mode' => 'manual_transfer',
                    'sender_bank' => $validated['sender_bank'],
                    'sender_name' => $validated['sender_name'],
                    'transfer_date' => $validated['transfer_date'],
                    'tenant_note' => $validated['tenant_note'] ?? null,
                    'original_filename' => $file->getClientOriginalName(),
                    'uploaded_by' => $user->name,
                    'uploaded_at' => now()->toDateTimeString(),
                ],
            ]);

            $lockedInvoice->update([
                'status' => 'pending_verification',
            ]);

            return $created;
        });

        if (! $payment) {
            Storage::disk('local')->delete($path);

            return back()->with('error', 'Tagihan ini sudah lunas sebelumnya.');
        }

        // Kirim notifikasi email ke owner/admin (aman dalam try/catch agar tidak menggagalkan upload)
        try {
            $recipients = User::role(['owner', 'super_admin'])->get();
            foreach ($recipients as $recipient) {
                $recipient->notify(new PaymentStatusNotification(
                    $invoice->fresh(['lease.room.property', 'lease.tenant']),
                    $payment,
                    'proof_uploaded_owner'
                ));
            }
        } catch (Throwable) {
            // Email gagal tidak menghalangi proses penyimpanan bukti.
        }

        return back()->with('success', "Bukti transfer untuk {$invoice->invoice_number} berhasil dikirim! Tim pengelola akan segera memverifikasi.");
    }

    /**
     * Akses aman file bukti transfer (private storage — hanya penyewa pemilik & pengelola).
     */
    public function viewProof(Request $request, Payment $payment): BinaryFileResponse
    {
        $payment->loadMissing('invoice.lease');
        $user = $request->user();

        $isOwnerOrAdmin = $user->hasAnyRole(['super_admin', 'owner', 'staff']);
        $isTenantOwner = $payment->invoice?->lease?->tenant_id === $user->id;

        abort_unless($isOwnerOrAdmin || $isTenantOwner, 403);
        abort_unless(filled($payment->proof_path) && Storage::disk('local')->exists($payment->proof_path), 404);

        $fullPath = Storage::disk('local')->path($payment->proof_path);
        $mimeType = Storage::disk('local')->mimeType($payment->proof_path) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.basename($payment->proof_path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Simulasi pembayaran sandbox (hanya aktif di environment local).
     */
    public function simulatePay(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $user = $request->user();
        abort_unless($invoice->lease->tenant_id === $user->id, 403);

        if ($invoice->status === 'paid') {
            return back()->with('success', 'Invoice ini sudah lunas sebelumnya (tidak ada penagihan ganda).');
        }

        if ($invoice->status === 'cancelled') {
            return back()->with('error', 'Tagihan ini sudah dibatalkan.');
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