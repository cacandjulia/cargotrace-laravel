<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi in-app (disimpan di tabel notifications). */
class ShipmentAlert extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public int $shipmentId,
        public string $tone = 'amber',
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'shipment_id' => $this->shipmentId, 'tone' => $this->tone];
    }
}
