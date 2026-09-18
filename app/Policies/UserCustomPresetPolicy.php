<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserCustomPreset;

class UserCustomPresetPolicy
{
    /**
     * Determine if the user can view the preset.
     */
    public function view(User $user, UserCustomPreset $preset): bool
    {
        return $user->id === $preset->user_id;
    }

    /**
     * Determine if the user can update the preset.
     */
    public function update(User $user, UserCustomPreset $preset): bool
    {
        return $user->id === $preset->user_id;
    }

    /**
     * Determine if the user can delete the preset.
     */
    public function delete(User $user, UserCustomPreset $preset): bool
    {
        return $user->id === $preset->user_id;
    }
}
