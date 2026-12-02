<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = trim((string) $request->user()?->role);

        abort_unless(
            $request->user() !== null && in_array($role, $roles, true),
            Response::HTTP_FORBIDDEN,
        );

        return $next($request);
    }
}
