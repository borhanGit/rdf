<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Super-admins (is_admin) are granted every ability, mirroring the
        // behaviour of the reference project. Role-based staff rely on the
        // permissions assigned to their role.
        Gate::before(function ($user, $ability) {
            return $user->is_admin ? true : null;
        });
    }
}
