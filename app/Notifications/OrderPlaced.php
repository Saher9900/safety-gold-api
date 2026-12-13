<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;
    public function __construct(private readonly Order $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Order '.$this->order->number.' confirmed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your order '.$this->order->number.' has been placed.')
            ->line('Total: '.$this->order->total.' '.$this->order->currency)
            ->line('Payment method: '.str_replace('_', ' ', $this->order->payment_method))
            ->line('Thank you for shopping with Safety Gold.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'order_id' => $this->order->getKey(),
            'order_number' => $this->order->number,
            'status' => $this->order->status,
            'total' => $this->order->total,
            'currency' => $this->order->currency,
        ];
    }
}
