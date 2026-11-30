<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StarCustomerNotification extends Notification
{
    use Queueable;

    public function __construct(public User $user, public Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $value = (float) Setting::get('star_customer_discount_value', 0);
        $type = Setting::get('star_customer_discount_type', 'percentage');
        $discount = $type === 'percentage'
            ? $value.'% off'
            : '৳'.number_format($value, 2).' off';

        return [
            'icon' => 'star',
            'message' => "🎉 You're now a Star Customer! Enjoy {$discount} on every order this month.",
            'url' => route('account.profile'),
            'order_id' => $this->order->id,
        ];
    }
}
