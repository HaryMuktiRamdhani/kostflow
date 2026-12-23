<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentStatusNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $event  proof_uploaded_owner|payment_approved_tenant|payment_rejected_tenant
     */
    public function __construct(
        public Invoice $invoice,
        public Payment $payment,
        public string $event,
        public ?string $adminNote = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoiceNumber = $this->invoice->invoice_number;
        $amountFormatted = 'Rp '.number_format($this->invoice->total_amount, 0, ',', '.');
        $roomLabel = $this->invoice->lease?->room
            ? $this->invoice->lease->room->property->name.' — Kamar '.$this->invoice->lease->room->room_number
            : 'Kamar Sewa';

        return match ($this->event) {
            'proof_uploaded_owner' => (new MailMessage)
                ->subject("[KostFlow] Bukti Transfer Baru — {$invoiceNumber}")
                ->greeting('Halo Pengelola,')
                ->line("Penyewa telah mengunggah bukti transfer manual untuk tagihan {$invoiceNumber}.")
                ->line("Unit: {$roomLabel}")
                ->line("Nominal: {$amountFormatted}")
                ->line('Penyewa: '.($this->invoice->lease?->tenant?->name ?? '-'))
                ->action('Periksa di Panel Admin', url('/admin/invoices'))
                ->line('Silakan verifikasi mutasi rekening lalu klik Setujui atau Tolak beserta catatan.'),

            'payment_approved_tenant' => (new MailMessage)
                ->subject("[KostFlow] Pembayaran Disetujui — {$invoiceNumber}")
                ->greeting('Halo '.$notifiable->name.',')
                ->line("Pembayaran untuk tagihan {$invoiceNumber} ({$amountFormatted}) telah diverifikasi dan dinyatakan LUNAS.")
                ->line("Unit: {$roomLabel}")
                ->when(filled($this->adminNote), fn (MailMessage $mail) => $mail->line('Catatan Admin: '.$this->adminNote))
                ->action('Lihat & Unduh Kwitansi PDF', url('/dashboard'))
                ->line('Terima kasih telah melakukan pembayaran tepat waktu.'),

            default => (new MailMessage)
                ->subject("[KostFlow] Bukti Transfer Ditolak — {$invoiceNumber}")
                ->greeting('Halo '.$notifiable->name.',')
                ->line("Bukti transfer untuk tagihan {$invoiceNumber} ({$amountFormatted}) belum dapat kami setujui.")
                ->line("Unit: {$roomLabel}")
                ->when(filled($this->adminNote), fn (MailMessage $mail) => $mail->line('Alasan Penolakan: '.$this->adminNote))
                ->action('Upload Ulang Bukti Transfer', url('/dashboard'))
                ->line('Silakan perbaiki dan unggah ulang bukti transfer yang valid melalui dashboard penyewa.'),
        };
    }
}