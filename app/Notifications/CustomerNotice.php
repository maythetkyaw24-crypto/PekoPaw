<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One simple in-app notice for customers (order shipped, booking confirmed,
 * payment reminder, account activated, ...). Stored in the notifications table
 * and shown on /account/notifications.
 */
class CustomerNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
