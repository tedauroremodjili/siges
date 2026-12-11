<?php

namespace App\Infrastructure\Notification\Sms;

use App\Domain\Notification\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Development driver: the SMS is written to the application log. */
class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): string
    {
        Log::info('SMS', ['to' => $to, 'message' => $message]);

        return 'log-'.Str::uuid();
    }
}
