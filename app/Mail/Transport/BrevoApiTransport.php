<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('BREVO_API_KEY belum diisi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        $to = array_map(
            fn ($address) => array_filter([
                'email' => $address->getAddress(),
                'name' => $address->getName() ?: null,
            ]),
            $email->getTo(),
        );

        $payload = array_filter([
            'sender' => array_filter([
                'email' => $from?->getAddress() ?: (string) config('mail.from.address'),
                'name' => $from?->getName() ?: (string) config('mail.from.name', 'KostFlow'),
            ]),
            'to' => array_values($to),
            'subject' => $email->getSubject() ?? '',
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ], fn ($value) => $value !== null && $value !== '');

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Brevo API error ('.$response->status().'): '.$response->body()
            );
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}