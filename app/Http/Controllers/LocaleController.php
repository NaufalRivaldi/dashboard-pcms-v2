<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Requests\LocaleUpdateRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    private const int COOKIE_LIFETIME_IN_MINUTES = 60 * 24 * 365;

    /**
     * Remember the chosen language for this browser and for the signed-in user.
     */
    public function __invoke(LocaleUpdateRequest $request): RedirectResponse
    {
        $locale = $request->enum('locale', Locale::class);

        $request->user()?->update(['locale' => $locale]);

        return back()->withCookie(cookie('locale', $locale->value, self::COOKIE_LIFETIME_IN_MINUTES));
    }
}
