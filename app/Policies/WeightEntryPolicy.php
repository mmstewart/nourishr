<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeightEntry;

class WeightEntryPolicy
{
    public function viewAny(User $user)
    {
        return true;
    }

    public function create(User $user)
    {
        return true;
    }

    public function update(User $user, WeightEntry $weightEntry)
    {
        return $user->id === $weightEntry->user_id;
    }
}
