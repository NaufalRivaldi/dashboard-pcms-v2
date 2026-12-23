<?php

namespace App\Policies;

use App\Models\Region;
use App\Models\User;

class RegionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-master-data');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-master-data');
    }

    public function update(User $user, Region $region): bool
    {
        return $user->can('manage-master-data');
    }

    public function delete(User $user, Region $region): bool
    {
        return $user->can('manage-master-data');
    }
}
