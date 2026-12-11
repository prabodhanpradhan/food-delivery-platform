<?php

namespace App\Notifications;

use App\Modules\Ordering\Models\Order;
use App\Modules\Shared\Enums\OrderStatus;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{
    use Queueable;

    /**
     * @param  array{extra?: string|null}  $context
     */
    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $status,
        public readonly array $context = [],
    ) {}

    /**
     * @return list<string|class-string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', WhatsAppChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $label = $this->statusLabel();
        $restaurant = $this->order->restaurant?->name ?? 'your restaurant';

        $mail = (new MailMessage)
            ->subject("Order {$this->order->order_number} is {$label}")
            ->greeting('Hi '.($notifiable->name ?? 'there').',')
            ->line("Your order {$this->order->order_number} from {$restaurant} is now {$label}.")
            ->line($this->customerMessage());

        if ($this->extraMessage() !== null) {
            $mail->line($this->extraMessage());
        }

        return $mail
            ->action('View order', url('/orders/'.$this->order->id))
            ->line('Thanks for ordering with us.');
    }

    /**
     * @return array{body: string, order_id: int, status: string}
     */
    public function toWhatsApp(object $notifiable): array
    {
        return [
            'body' => $this->whatsAppBody($notifiable),
            'order_id' => (int) $this->order->id,
            'status' => $this->status->value,
        ];
    }

    /**
     * @return array{order_id: int, order_number: string, status: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => (int) $this->order->id,
            'order_number' => $this->order->order_number,
            'status' => $this->status->value,
            'message' => trim($this->customerMessage().' '.($this->extraMessage() ?? '')),
        ];
    }

    private function whatsAppBody(object $notifiable): string
    {
        $name = $notifiable->name ?? 'there';
        $label = $this->statusLabel();
        $restaurant = $this->order->restaurant?->name ?? 'the restaurant';
        $extra = $this->extraMessage();

        $body = "Hi {$name}, your order {$this->order->order_number} from {$restaurant} is now {$label}. {$this->customerMessage()}";

        return $extra ? "{$body} {$extra}" : $body;
    }

    private function customerMessage(): string
    {
        return match ($this->status) {
            OrderStatus::Confirmed => 'The kitchen confirmed your order.',
            OrderStatus::Preparing => 'Your food is being prepared.',
            OrderStatus::Ready => 'Your order is ready for pickup by the rider.',
            OrderStatus::OutForDelivery => 'A rider is on the way with your order.',
            OrderStatus::Delivered => 'Your order has been delivered. Enjoy!',
            OrderStatus::Cancelled => 'Your order was cancelled.',
            default => 'We will keep you posted on the next update.',
        };
    }

    private function extraMessage(): ?string
    {
        $extra = $this->context['extra'] ?? null;

        return is_string($extra) && $extra !== '' ? $extra : null;
    }

    private function statusLabel(): string
    {
        return str_replace('_', ' ', $this->status->value);
    }
}
