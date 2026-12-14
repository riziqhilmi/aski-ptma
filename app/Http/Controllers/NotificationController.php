<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $notifications = Schema::hasTable('notifications')
            ? $user->notifications()->latest()->paginate(20)->withQueryString()->through(fn (DatabaseNotification $notification) => $this->present($notification))
            : ['data' => [], 'links' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0];
        $prefix = $user->role === 'admin' ? 'admin' : 'member';

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => Schema::hasTable('notifications') ? $user->unreadNotifications()->count() : 0,
            'role' => $user->role,
            'routePrefix' => $prefix,
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        abort_unless(Schema::hasTable('notifications'), 404);
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();
        $target = $record->data['url'] ?? null;
        $fallback = route($request->user()->role === 'admin' ? 'admin.notifications.index' : 'member.notifications.index', [], false);

        if (! is_string($target) || ! str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\') || parse_url($target, PHP_URL_HOST) !== null) {
            $target = $fallback;
        }
        $path = parse_url($target, PHP_URL_PATH);
        $prefix = $request->user()->role === 'admin' ? '/admin/' : '/member/';
        if (! is_string($path) || ! str_starts_with($path, $prefix)) {
            $target = $fallback;
        }

        return redirect()->to($target);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        if (Schema::hasTable('notifications')) {
            $request->user()->unreadNotifications()->update(['read_at' => now()]);
        }

        return back();
    }

    public function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'Pemberitahuan',
            'message' => $notification->data['message'] ?? '',
            'url' => $notification->data['url'] ?? null,
            'category' => $notification->data['category'] ?? null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at_human' => $notification->created_at?->locale('id')->diffForHumans(),
        ];
    }
}
