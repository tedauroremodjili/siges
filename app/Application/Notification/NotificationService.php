<?php

namespace App\Application\Notification;

use App\Domain\Identity\Models\User;
use App\Domain\Notification\Models\NotificationDelivery;
use App\Domain\School\Models\School;
use App\Domain\Student\Models\Guardian;
use App\Jobs\SendNotificationDelivery;
use App\Notifications\SchoolNotification;
use Illuminate\Support\Collection;

/**
 * Fans one event out to its recipients:
 *  - in-app notification for every user account (always);
 *  - e-mail and/or SMS when the school enables the channel, the recipient has
 *    the address and has not opted out (users choose in their profile);
 *  - guardians without an account are reached by e-mail / SMS only.
 * Each e-mail / SMS is a NotificationDelivery sent by a queued job with retries.
 */
class NotificationService
{
    /**
     * @param  Collection<int,User>  $users
     * @param  Collection<int,Guardian>  $guardians  contacts without a user account
     */
    public function notify(School $school, string $event, Collection $users, Collection $guardians, string $key, array $params = [], ?string $url = null, bool $external = true): int
    {
        $users->each->notify(new SchoolNotification($key, $params, $url));

        $channels = array_values(array_filter([
            $school->setting('notify_mail') ? 'mail' : null,
            $school->setting('notify_sms') ? 'sms' : null,
        ]));
        if ($channels === [] || ! $external) {
            return 0;
        }

        $recipients = [];
        foreach ($users as $user) {
            $wanted = $user->notification_channels ?? NotificationDelivery::CHANNELS;
            $addresses = ['mail' => $user->email, 'sms' => $user->phone ?: ($user->guardian?->phone ?? $user->staffMember?->phone ?? $user->student?->phone)];
            foreach ($channels as $channel) {
                if (in_array($channel, $wanted, true) && $addresses[$channel]) {
                    $recipients[$channel.'|'.$addresses[$channel]] = [$channel, $addresses[$channel], $user->name, $user->id, $user->locale ?: $school->default_locale];
                }
            }
        }
        foreach ($guardians as $guardian) {
            foreach ($channels as $channel) {
                $address = $channel === 'mail' ? $guardian->email : $guardian->phone;
                if ($address) {
                    $recipients[$channel.'|'.$address] ??= [$channel, $address, $guardian->full_name, null, $school->default_locale];
                }
            }
        }

        foreach ($recipients as [$channel, $address, $name, $userId, $locale]) {
            $delivery = NotificationDelivery::create([
                'school_id' => $school->id,
                'channel' => $channel,
                'event' => $event,
                'recipient' => $address,
                'recipient_name' => $name,
                'user_id' => $userId,
                'subject' => __(':school — notification', ['school' => $school->name], $locale),
                'body' => __($key, $params, $locale).($channel === 'sms' ? '' : "\n"),
            ]);
            SendNotificationDelivery::dispatch($delivery->id, $url ? url($url) : null)->afterCommit();
        }

        return count($recipients);
    }
}
