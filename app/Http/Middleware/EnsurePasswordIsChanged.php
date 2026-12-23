<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    private const array ALLOWED_ROUTES = [
        'password.change',
        'user-password.update',
        'logout',
        'locale.update',
    ];

    /**
     * Keep users on the change-password page until they have chosen their own password.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password || $request->routeIs(self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        return to_route('password.change', status: Response::HTTP_SEE_OTHER);
    }
}
