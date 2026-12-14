<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminMemberPasswordUpdateRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();
        $search = trim((string) $request->query('q', ''));
        $completeProfile = static function (Builder $profile): void {
            $profile->whereIn('account_type', ['individual', 'institution'])
                ->whereRaw("TRIM(COALESCE(phone, '')) <> ''")
                ->whereRaw("TRIM(COALESCE(address, '')) <> ''")
                ->where(function (Builder $types): void {
                    $types->where('account_type', 'individual')
                        ->orWhere(function (Builder $institution): void {
                            $institution->where('account_type', 'institution')
                                ->whereRaw("TRIM(COALESCE(institution_name, '')) <> ''")
                                ->whereRaw("TRIM(COALESCE(responsible_name, '')) <> ''")
                                ->whereIn('sentra_status', ['mandiri', 'lppm', 'lembaga_lain'])
                                ->where(function (Builder $sentra): void {
                                    $sentra->where('sentra_status', '!=', 'lembaga_lain')
                                        ->orWhereRaw("TRIM(COALESCE(sentra_institution_name, '')) <> ''");
                                });
                        });
                });
        };
        $incompleteProfile = static function (Builder $profile): void {
            $profile->where(function (Builder $missing): void {
                $missing->whereNull('account_type')
                    ->orWhereNotIn('account_type', ['individual', 'institution'])
                    ->orWhereRaw("TRIM(COALESCE(phone, '')) = ''")
                    ->orWhereRaw("TRIM(COALESCE(address, '')) = ''")
                    ->orWhere(function (Builder $institution): void {
                        $institution->where('account_type', 'institution')
                            ->where(function (Builder $details): void {
                                $details->whereRaw("TRIM(COALESCE(institution_name, '')) = ''")
                                    ->orWhereRaw("TRIM(COALESCE(responsible_name, '')) = ''")
                                    ->orWhereNull('sentra_status')
                                    ->orWhereNotIn('sentra_status', ['mandiri', 'lppm', 'lembaga_lain'])
                                    ->orWhere(function (Builder $otherSentra): void {
                                        $otherSentra->where('sentra_status', 'lembaga_lain')
                                            ->whereRaw("TRIM(COALESCE(sentra_institution_name, '')) = ''");
                                    });
                            });
                    });
            });
        };

        $accounts = User::query()
            ->where('role', 'member')
            ->with('memberProfile')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($accounts) use ($search): void {
                    $accounts->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhereHas('memberships', fn ($memberships) => $memberships->where('member_number', 'like', '%'.$search.'%'));
                });
            })
            ->when(in_array($type, ['individual', 'institution'], true), fn ($query) => $query->whereHas('memberProfile', fn ($profile) => $profile->where('account_type', $type)))
            ->when($type === 'unselected', fn ($query) => $query->whereDoesntHave('memberProfile'))
            ->when($status === 'belum_lengkap', function ($query) use ($incompleteProfile): void {
                $query->where(function (Builder $accounts) use ($incompleteProfile): void {
                    $accounts->whereDoesntHave('memberProfile')
                        ->orWhereHas('memberProfile', $incompleteProfile);
                });
            })
            ->when($status === 'lengkap', fn ($query) => $query->whereHas('memberProfile', $completeProfile))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'account_type' => $user->memberProfile?->account_type,
                'avatar_url' => $user->memberProfile?->avatar_url,
                'completion_status' => $user->memberProfile?->completion_status ?? 'belum lengkap',
            ]);

        return Inertia::render('Admin/Accounts/Index', [
            'accounts' => $accounts,
            'filters' => ['type' => $type, 'status' => $status, 'q' => $search],
        ]);
    }

    public function show(User $user): Response
    {
        abort_unless($user->role === 'member', 404);
        $user->load(['memberProfile', 'memberships.invoice', 'membershipApplications.invoice.payments', 'intellectualProperties', 'issuedMembershipDocuments.membership']);

        $memberships = $user->memberships->sortByDesc('starts_at')->values()->map(function ($membership): array {
            $displayStatus = $membership->status !== 'active'
                ? $membership->status
                : ($membership->starts_at->gt(today()) ? 'upcoming' : ($membership->ends_at->lt(today()) ? 'expired' : 'active'));

            return array_merge($membership->toArray(), ['display_status' => $displayStatus]);
        });
        $applications = $user->membershipApplications->sortByDesc('submitted_at')->values();
        $applications->each(function ($application): void {
            $application->needs_status_review = $application->invoice?->status === 'paid'
                && $application->invoice->payments->contains('status', 'verified')
                && $application->status !== 'completed';
        });

        return Inertia::render('Admin/Accounts/Show', [
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'profile' => $user->memberProfile,
                'completion_status' => $user->memberProfile?->completion_status ?? 'belum lengkap',
                'memberships' => $memberships,
                'applications' => $applications,
                'intellectual_properties' => $user->intellectualProperties->sortByDesc('application_date')->values(),
                'membership_documents' => $user->issuedMembershipDocuments->sortByDesc('issued_at')->values(),
            ],
        ]);
    }

    public function updatePassword(AdminMemberPasswordUpdateRequest $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        return to_route('admin.accounts.show', $user)->with('success', 'Password Member berhasil diperbarui.');
    }
}
