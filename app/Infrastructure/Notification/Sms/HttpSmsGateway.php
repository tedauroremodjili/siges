<?php

namespace App\Infrastructure\Notification\Sms;

use App\Domain\Notification\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Generic gateway for local providers: POST {to, message, sender} as JSON with a
 * bearer token; the response may carry an "id".
 */
class HttpSmsGateway implements SmsGateway
{
    public function __construct(private readonly string $url, private readonly ?string $token, private readonly string $sender) {}

    public function send(string $to, string $message): string
    {
        $response = Http::withToken((string) $this->token)->acceptJson()->timeout(15)
            ->post($this->url, ['to' => $to, 'message' => $message, 'sender' => $this->sender]);
        if ($response->failed()) {
            throw new RuntimeException('SMS gateway: HTTP '.$response->status());
        }

        return (string) ($response->json('id') ?? $response->json('reference') ?? '');
    }
}
