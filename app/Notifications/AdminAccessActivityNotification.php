<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminAccessActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $event,
        public ?int $requestId,
        public string $title,
        public string $message,
        public string $level = 'info',
        public ?string $routeName = null,
        public array $routeParams = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return array_filter([
            'event' => $this->event,
            'request_id' => $this->requestId,
            'title' => $this->title,
            'message' => $this->message,
            'level' => $this->level,
            'route_name' => $this->routeName,
            'route_params' => $this->routeParams ?: null,
        ], static fn ($value) => $value !== null);
    }
}
