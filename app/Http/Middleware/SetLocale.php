<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * RX-28: screen language. Order: the user's saved choice, then the choice
 * made on the login page (session), then the app default (Bangla).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->preferred_language
            ?? $request->session()->get('locale')
            ?? config('app.locale');

        App::setLocale(in_array($locale, ['bn', 'en'], true) ? $locale : 'bn');

        return $next($request);
    }
}
