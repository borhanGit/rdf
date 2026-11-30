<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Mark a single notification as read and send the user to its target.
     */
    public function read(DatabaseNotification $notification)
    {
        $this->ensureOwns($notification);

        $url = $notification->data['url'] ?? null;
        $notification->markAsRead();

        return $url ? redirect($url) : redirect()->back();
    }

    /**
     * Mark every notification for the current user as read.
     */
    public function readAll()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return redirect()->back();
    }

    private function ensureOwns(DatabaseNotification $notification): void
    {
        if ($notification->notifiable_id !== Auth::id()
            || $notification->notifiable_type !== User::class) {
            abort(403);
        }
    }
}
