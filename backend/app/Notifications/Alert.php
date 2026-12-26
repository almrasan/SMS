<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** A short in-app message that links to a page. Keep marks and other private details out of the title. */
class Alert extends Notification
{
    public function __construct(private string $title, private string $url) {}

    /**
     * @return array<int, string>
     */
    public function via(): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return ['title' => $this->title, 'url' => $this->url];
    }
}
