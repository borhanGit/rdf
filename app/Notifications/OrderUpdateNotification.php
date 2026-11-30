<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderUpdateNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order, public string $type) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        if ($this->type === 'paid') {
            $message = 'Payment received for order '.$this->order->order_number
                .' (৳'.number_format((float) $this->order->paid_amount, 2).').';
            $icon = 'paid';
        } else {
            $labels = [
                'pending' => 'Pending',
                'placed' => 'Placed',
                'confirmed' => 'Confirmed',
                'processed' => 'Processed',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered',
                'cancelled' => 'Cancelled',
            ];
            $label = $labels[$this->order->status] ?? ucfirst($this->order->status);
            $message = 'Your order '.$this->order->order_number.' is now '.$label.'.';
            $icon = 'status';
        }

        return [
            'icon' => $icon,
            'message' => $message,
            'url' => route('account.orders.show', $this->order),
            'order_id' => $this->order->id,
        ];
    }
}
