<?php

namespace App\Jobs;

use App\Domain\Notification\Contracts\SmsGateway;
use App\Domain\Notification\Models\NotificationDelivery;
use App\Mail\DeliveryMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one delivery. Failures are retried with a growing delay up to
 * siges.delivery_attempts, then the delivery is marked as failed (it can be
 * retried by hand from the deliveries page).
 */
class SendNotificationDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1; // retries are managed on the delivery itself

    public function __construct(public readonly int $deliveryId, public readonly ?string $link = null) {}

    public function handle(SmsGateway $sms): void
    {
        $delivery = NotificationDelivery::withoutGlobalScopes()->find($this->deliveryId);
        if (! $delivery || $delivery->status !== 'pending') {
            return; // cancelled, already sent or picked by another worker
        }
        $delivery->transitionTo('sending', null, ['attempts' => $delivery->attempts + 1]);

        try {
            $reference = $delivery->channel === 'mail'
                ? $this->mail($delivery)
                : $sms->send($delivery->recipient, trim($delivery->body));
            $delivery->transitionTo('sent', null, ['sent_at' => now(), 'provider_reference' => $reference, 'last_error' => null]);
        } catch (Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 1000);
            if ($delivery->attempts >= (int) config('siges.delivery_attempts', 3)) {
                $delivery->transitionTo('failed', $error, ['last_error' => $error]);

                return;
            }
            $delivery->transitionTo('pending', $error, ['last_error' => $error]);
            self::dispatch($delivery->id, $this->link)->delay(now()->addMinutes(5 * $delivery->attempts));
        }
    }

    private function mail(NotificationDelivery $delivery): string
    {
        Mail::to($delivery->recipient, $delivery->recipient_name)->send(new DeliveryMail((string) $delivery->subject, trim($delivery->body), $this->link));

        return '';
    }
}
