<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminProfileUpdateRequest;
use App\Http\Requests\PasswordUpdateRequest;
use App\Services\ProfileService;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('admin.profile', compact('user'));
    }

    public function updateProfile(AdminProfileUpdateRequest $request, ProfileService $profileService)
    {
        $data = $request->validated();
        $avatar = $request->file('avatar');
        unset($data['avatar']);

        $profileService->updateProfile($request->user(), $data, $avatar);

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(PasswordUpdateRequest $request, ProfileService $profileService)
    {
        $profileService->changePassword($request->user(), $request->validated('password'));

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Password changed successfully.');
    }
}
