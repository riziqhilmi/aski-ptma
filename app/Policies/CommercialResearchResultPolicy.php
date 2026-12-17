<?php

namespace App\Policies;

use App\Models\CommercialResearchResult;
use App\Models\User;

class CommercialResearchResultPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'member'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'member' && $user->hasVerifiedMembershipPayment();
    }

    public function update(User $user, CommercialResearchResult $result): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'member' && $result->user_id === $user->id);
    }

    public function view(User $user, CommercialResearchResult $result): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'member' && $result->user_id === $user->id);
    }
}
