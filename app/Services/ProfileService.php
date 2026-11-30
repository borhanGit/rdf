<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;

class ProfileService
{
    /**
     * Update the given user's profile fields and optionally replace their avatar.
     *
     * @param  array<string, mixed>  $data  Validated, avatar-less profile fields.
     */
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): void
    {
        $user->update($data);

        if ($avatar) {
            $user->clearMediaCollection('avatar');
            $user->addMedia($avatar)->toMediaCollection('avatar');
        }
    }

    public function changePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);
    }
}
