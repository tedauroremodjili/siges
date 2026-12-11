<?php

namespace App\Domain\Notification\Contracts;

interface SmsGateway
{
    /**
     * Sends one text message and returns the provider reference.
     *
     * @throws \RuntimeException when the provider refuses the message
     */
    public function send(string $to, string $message): string;
}
