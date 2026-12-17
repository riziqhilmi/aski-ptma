<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberProfileUpdateRequest;
use App\Models\MemberProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MemberProfileController extends Controller
{
    public function edit(): Response
    {
        $user = request()->user();
        $profile = $user->memberProfile ?? new MemberProfile();

        return Inertia::render('Member/Profile/Edit', [
            'user' => $user->only('name', 'email'),
            'accountTypeLocked' => $user->hasVerifiedMembershipPayment(),
            'profile' => $profile->only(
                'account_type',
                'sentra_status',
                'sentra_institution_name',
                'phone',
                'address',
                'institution_name',
                'responsible_name',
                'responsible_position',
                'avatar_url',
                'completion_status'
            ),
        ]);
    }

    public function update(MemberProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $user->update($request->safe()->only('name', 'email'));
            $profile = $user->memberProfile ?? new MemberProfile(['user_id' => $user->id]);

            if ($profile->exists) {
                $this->authorize('update', $profile);
            }

            $profile->fill($request->safe()->only(
                'account_type',
                'sentra_status',
                'sentra_institution_name',
                'phone',
                'address',
                'institution_name',
                'responsible_name',
                'responsible_position'
            ));

            if ($request->boolean('remove_avatar') && $profile->avatar_path) {
                Storage::disk('public')->delete($profile->avatar_path);
                $profile->avatar_path = null;
            }

            if ($request->hasFile('avatar')) {
                if ($profile->avatar_path) {
                    Storage::disk('public')->delete($profile->avatar_path);
                }
                $profile->avatar_path = $request->file('avatar')->store('avatars', 'public');
            }

            $profile->save();
        });

        return to_route('member.profile.edit')->with('success', 'Profil berhasil disimpan.');
    }
}
