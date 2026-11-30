<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users'],
            'address' => ['nullable', 'string', 'max:1000'],
            // Same policy as PasswordUpdateRequest (account password change):
            // min 8 chars, so the two flows can never disagree.
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ], [
            'email.required' => 'Please provide either an email or a phone number.',
        ]);

        if (! $validated['email'] && ! $validated['phone']) {
            throw ValidationException::withMessages([
                'email' => 'Please provide either an email or a phone number.',
            ]);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'password' => $validated['password'],
        ]);

        Auth::login($user);

        return redirect()->route('home');
    }
}
