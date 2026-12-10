<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('agent') && $user->agent !== null);
    }

    public function update(User $user, Property $property): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('agent') && $user->agent?->id === $property->agent_id);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }
}
