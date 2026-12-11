<?php

namespace App\Notifications\Channels;

use App\Modules\Ordering\Models\WhatsAppMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        /** @var array{body: string, order_id?: int|null, status?: string|null} $payload */
        $payload = $notification->toWhatsApp($notifiable);

        $phone = method_exists($notifiable, 'routeNotificationForWhatsApp')
            ? $notifiable->routeNotificationForWhatsApp()
            : ($notifiable->phone ?? null);

        $message = WhatsAppMessage::query()->create([
            'user_id' => $notifiable->id ?? null,
            'order_id' => $payload['order_id'] ?? null,
            'to_phone' => $phone,
            'to_name' => $notifiable->name ?? null,
            'status' => $payload['status'] ?? null,
            'body' => $payload['body'],
        ]);

        Log::info('whatsapp.message', [
            'id' => $message->id,
            'to' => $phone,
            'status' => $message->status,
            'body' => $message->body,
        ]);
    }
}
