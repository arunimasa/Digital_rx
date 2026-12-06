<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** RX-28: switch the screen language between Bangla and English. */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(in_array($locale, ['bn', 'en'], true), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->update(['preferred_language' => $locale]);

        return back();
    }
}
