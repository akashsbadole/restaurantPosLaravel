<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markRead(Request $request, string $notificationId): RedirectResponse
    {
        $validated = $request->validate([
            'redirect' => ['nullable', 'string', 'max:2048'],
        ]);

        $notification = $request->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();

        $notification->markAsRead();

        $redirect = $validated['redirect'] ?? '/admin';

        if (! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        return redirect()->to($redirect);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications->markAsRead();

        return back()->with('status', __('All notifications marked as read.'));
    }
}
