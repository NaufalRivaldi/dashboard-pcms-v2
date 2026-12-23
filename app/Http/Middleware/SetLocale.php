<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Use the language of the signed-in user, then the cookie, then the default.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()->locale ?? $this->localeFromCookie($request);

        if ($locale !== null) {
            app()->setLocale($locale->value);
        }

        return $next($request);
    }

    private function localeFromCookie(Request $request): ?Locale
    {
        $cookie = $request->cookie('locale');

        return is_string($cookie) ? Locale::tryFrom($cookie) : null;
    }
}
