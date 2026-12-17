<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user?->loadMissing('memberProfile');
        $this->markCurrentSectionNotificationsAsRead($request, $user);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'avatar_url' => $user->memberProfile?->avatar_url,
                    'account_type' => $user->memberProfile?->account_type,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notifications' => fn () => $user && Schema::hasTable('notifications') ? (function () use ($user): array {
                $unread = $user->unreadNotifications()->get(['data']);
                $categories = $unread->countBy(fn ($notification) => $notification->data['category'] ?? 'other');

                return [
                'unread_count' => $unread->count(),
                'unread_by_category' => [
                    'membership_updates' => $categories->get('membership_updates', 0),
                    'invoice_updates' => $categories->get('invoice_updates', 0),
                    'payment_updates' => $categories->get('payment_updates', 0),
                    'support_updates' => $categories->get('support_updates', 0),
                ],
                'items' => $user->notifications()->latest()->limit(5)->get()->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Pemberitahuan',
                    'message' => $notification->data['message'] ?? '',
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at_human' => $notification->created_at?->locale('id')->diffForHumans(),
                ])->values(),
                ];
            })() : ['unread_count' => 0, 'unread_by_category' => [], 'items' => []],
        ];
    }

    private function markCurrentSectionNotificationsAsRead(Request $request, ?User $user): void
    {
        if (! $user || ! $request->isMethod('GET') || ! Schema::hasTable('notifications')) {
            return;
        }

        $routeName = $request->route()?->getName();
        if (! is_string($routeName)) {
            return;
        }

        $prefix = $user->role === 'admin' ? 'admin' : 'member';
        $sections = $user->role === 'admin'
            ? [
                'applications' => ['membership_updates'],
                'invoices' => ['invoice_updates'],
                'payments' => ['payment_updates'],
                'support-tickets' => ['support_updates'],
            ]
            : [
                'applications' => ['membership_updates'],
                'invoices' => ['invoice_updates', 'payment_updates'],
                'support' => ['support_updates'],
            ];

        foreach ($sections as $section => $categories) {
            if (! str_starts_with($routeName, "{$prefix}.{$section}.")) {
                continue;
            }

            $user->unreadNotifications()
                ->where(function ($query) use ($categories): void {
                    foreach ($categories as $category) {
                        $query->orWhere('data->category', $category);
                    }
                })
                ->update(['read_at' => now()]);

            return;
        }
    }
}
