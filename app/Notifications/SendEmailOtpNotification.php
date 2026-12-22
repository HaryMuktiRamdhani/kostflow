<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendEmailOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $otp,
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
        return (new MailMessage)
            ->subject('Kode Verifikasi OTP KostFlow: '.$this->otp)
            ->greeting('Halo '.$notifiable->name.'!')
            ->line('Gunakan kode OTP berikut untuk memverifikasi alamat email akun KostFlow kamu:')
            ->line('**'.$this->otp.'**')
            ->line('Kode ini berlaku selama **10 menit**. Jangan bagikan kode ini kepada siapa pun.')
            ->line('Jika kamu tidak merasa mendaftar di KostFlow, abaikan email ini.')
            ->salutation('Salam hangat, Tim KostFlow');
    }
}