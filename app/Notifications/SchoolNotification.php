<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** In-app notification; the message is a translation key rendered in the reader's locale. */
class SchoolNotification extends Notification
{
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
        public readonly ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['key' => $this->key, 'params' => $this->params, 'url' => $this->url];
    }
}
