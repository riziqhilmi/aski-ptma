<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InAppActivityNotification;
use Illuminate\Support\Facades\Schema;

class InAppNotificationService
{
    private const DEFAULT_PREFERENCES = [
        'membership_updates' => true,
        'invoice_updates' => true,
        'payment_updates' => true,
        'support_updates' => true,
    ];

    public function member(User $member, string $preference, string $title, string $message, string $url): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $preferences = array_merge(self::DEFAULT_PREFERENCES, $member->notification_preferences ?? []);
        if (! array_key_exists($preference, self::DEFAULT_PREFERENCES) || ! $preferences[$preference]) {
            return;
        }

        $member->notify(new InAppActivityNotification($title, $message, $url, $preference));
    }

    public function admins(string $preference, string $title, string $message, string $url): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        User::query()->where('role', 'admin')->each(function (User $admin) use ($preference, $title, $message, $url): void {
            $admin->notify(new InAppActivityNotification($title, $message, $url, $preference));
        });
    }

}
