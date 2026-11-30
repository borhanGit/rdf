<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks admins from the customer account area (/account/*).
 * Admins manage the shop from /admin — the storefront account area
 * is not part of their flow.
 */
class EnsureNotAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Block both super-admins and staff (any user with a role) from the
        // customer storefront account area — they belong in the admin panel.
        $user = $request->user();
        if ($user && ($user->is_admin || $user->roles()->exists())) {
            abort(403, 'Admins use the admin panel.');
        }

        return $next($request);
    }
}
