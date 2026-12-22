<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Models\Lease;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $eventType,
        public Lease $lease,
        public ?Invoice $invoice = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $room = $this->lease->room;
        $property = $room?->property;
        $roomLabel = ($property?->name ?? 'KostFlow').' — Kamar '.($room?->room_number ?? $this->lease->room_id);
        $totalFirst = number_format((int) ($this->lease->monthly_rent + $this->lease->deposit_amount), 0, ',', '.');
        $startDate = $this->lease->start_date?->format('d M Y') ?? '-';
        $expiresAt = $this->lease->booking_expires_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';

        return match ($this->eventType) {
            'owner_new_booking' => (new MailMessage)
                ->subject('Pengajuan Sewa Baru: '.$roomLabel)
                ->greeting('Halo '.$notifiable->name.'!')
                ->line('Ada pengajuan sewa kamar baru yang masuk di **KostFlow**.')
                ->line('• **Kamar:** '.$roomLabel)
                ->line('• **Calon Penyewa:** '.($this->lease->tenant?->name ?? '-').' ('.($this->lease->tenant?->email ?? '-').')')
                ->line('• **Mulai Masuk:** '.$startDate)
                ->line('• **Total Pertama:** Rp '.$totalFirst)
                ->line('• **Catatan / WA:** '.($this->lease->notes ?: '-'))
                ->action('Buka Panel Admin', url('/admin/leases'))
                ->salutation('Salam hangat, Tim KostFlow'),

            'tenant_booking_created' => (new MailMessage)
                ->subject('Pengajuan Sewa Diterima: '.$roomLabel)
                ->greeting('Halo '.$notifiable->name.'!')
                ->line('Pengajuan sewa kamu untuk **'.$roomLabel.'** sudah kami terima dan kamar ditahan sementara.')
                ->line('• **Tanggal Mulai Masuk:** '.$startDate)
                ->line('• **Total Tagihan Pertama:** Rp '.$totalFirst.($this->invoice ? ' (Invoice `'.$this->invoice->invoice_number.'`)' : ''))
                ->line('• **Batas Waktu Konfirmasi / Bayar:** '.$expiresAt)
                ->line('Jika melewati batas waktu tersebut, sistem akan membatalkan pengajuan secara otomatis dan membuka kembali kamar.')
                ->action('Lihat Dashboard Penyewa', url('/dashboard'))
                ->salutation('Salam hangat, Tim KostFlow'),

            'tenant_booking_approved' => (new MailMessage)
                ->subject('Pengajuan Sewa Disetujui: '.$roomLabel)
                ->greeting('Selamat '.$notifiable->name.'!')
                ->line('Pengajuan sewa kamu untuk **'.$roomLabel.'** telah **disetujui & diaktifkan** oleh pengelola.')
                ->line('• **Tanggal Mulai:** '.$startDate)
                ->line('• **Sewa Bulanan:** Rp '.number_format((int) $this->lease->monthly_rent, 0, ',', '.'))
                ->line('Sekarang kamu bisa memantau tagihan, mengunduh kwitansi PDF + QR, dan mengirim laporan kerusakan langsung dari dashboard.')
                ->action('Buka Dashboard Saya', url('/dashboard'))
                ->salutation('Salam hangat, Tim KostFlow'),

            'tenant_booking_rejected' => (new MailMessage)
                ->subject('Pengajuan Sewa Ditolak: '.$roomLabel)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Mohon maaf, pengajuan sewa kamu untuk **'.$roomLabel.'** belum dapat disetujui / dibatalkan oleh pengelola.')
                ->line('Silakan jelajahi kamar lain yang masih tersedia di katalog KostFlow.')
                ->action('Lihat Katalog Kost', url('/'))
                ->salutation('Salam hangat, Tim KostFlow'),

            default => (new MailMessage)
                ->subject('Pengajuan Sewa Kedaluwarsa: '.$roomLabel)
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Pengajuan sewa kamu untuk **'.$roomLabel.'** telah **dibatalkan otomatis** karena melewati batas waktu 24 jam.')
                ->line('Jika masih berminat, kamu dapat mengajukan sewa kembali selama kamar masih tersedia.')
                ->action('Cek Ketersediaan Kamar', url('/'))
                ->salutation('Salam hangat, Tim KostFlow'),
        };
    }
}