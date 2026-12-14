<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi in-app sederhana (disimpan di tabel notifications). */
class GeneralNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $tone = 'lav',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body,
            'url'   => $this->url,
            'tone'  => $this->tone,
        ];
    }
}
