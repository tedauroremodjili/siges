<?php

namespace App\Infrastructure\Notification\Sms;

use App\Domain\Notification\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioSmsGateway implements SmsGateway
{
    public function __construct(private readonly string $sid, private readonly string $token, private readonly string $from) {}

    public function send(string $to, string $message): string
    {
        $response = Http::asForm()->withBasicAuth($this->sid, $this->token)->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", ['To' => $to, 'From' => $this->from, 'Body' => $message]);
        if ($response->failed()) {
            throw new RuntimeException('Twilio: '.($response->json('message') ?? $response->status()));
        }

        return (string) $response->json('sid');
    }
}
