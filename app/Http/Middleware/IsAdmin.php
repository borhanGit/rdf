<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Super-admin (is_admin) or any user assigned at least one role (staff).
        if (! $user || (! $user->is_admin && ! $user->roles()->exists())) {
            abort(403, 'You are not authorized to access this area.');
        }

        return $next($request);
    }
}
