<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // A full browser navigation to an obsolete role page should leave the stale dashboard.
        // Other forbidden requests (including POST and resource permissions) remain forbidden.
        if ($request->user() && $request->user()->role!==$role && $request->isMethod('GET')
            && !$request->expectsJson() && $request->header('Sec-Fetch-Dest')==='document')
            return redirect()->route('session.changed');
        abort_unless($request->user()?->role === $role, 403);

        return $next($request);
    }
}
