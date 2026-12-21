<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Switch active UI locale (en, ms, zh) and persist across requests.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            abort(404);
        }

        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        return redirect()
            ->back(fallback: route('home'))
            ->withCookie(cookie('jjj_locale', $locale, 60 * 24 * 365));
    }
}
