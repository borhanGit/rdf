<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderUpdateNotification;
use App\Notifications\StarCustomerNotification;
use Illuminate\Support\Facades\Notification;

class OrderNotificationService
{
    /**
     * Alert every admin when a new order is placed.
     */
    public function newOrder(Order $order): void
    {
        $admins = User::where('is_admin', true)->get();
        if ($admins->isEmpty()) {
            return;
        }

        try {
            Notification::send($admins, new NewOrderNotification($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Tell the customer when an admin advances their order status
     * (confirmed / shipped / delivered).
     */
    public function statusUpdated(Order $order): void
    {
        if (! $order->user_id) {
            return;
        }

        try {
            $order->user->notify(new OrderUpdateNotification($order, 'status'));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Tell the customer when an admin marks their order paid.
     */
    public function paid(Order $order): void
    {
        if (! $order->user_id) {
            return;
        }

        try {
            $order->user->notify(new OrderUpdateNotification($order, 'paid'));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Congratulate the customer the moment they cross into star status.
     */
    public function becameStar(User $user, Order $order): void
    {
        try {
            $user->notify(new StarCustomerNotification($user, $order));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Notify the customer about becoming a star, but only on the transition
     * (when they were not a star before this action but are now).
     */
    public function checkStarCrossing(User $user, Order $order, bool $wasStar): void
    {
        if (! $user->id) {
            return;
        }

        if (app(StarCustomerService::class)->isStar($user->id, 0) && ! $wasStar) {
            $this->becameStar($user, $order);
        }
    }
}
