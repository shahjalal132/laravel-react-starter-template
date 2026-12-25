<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only users with the admin role or at least one permission may open the
 * admin panel. Self-registered users without permissions go to /dashboard.
 */
class EnsureCanAccessAdmin
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAdmin()) {
            return $request->expectsJson()
                ? abort(403)
                : redirect()->route('dashboard');
        }

        return $next($request);
    }
}
