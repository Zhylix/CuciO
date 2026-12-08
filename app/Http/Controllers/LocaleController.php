<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:en,id'],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        $previousUrl = url()->previous();
        $previousHost = parse_url($previousUrl, PHP_URL_HOST);

        if ($previousHost !== null && strcasecmp($previousHost, $request->getHost()) === 0) {
            return redirect()->to($previousUrl);
        }

        return redirect()->route($request->user() ? 'dashboard' : 'login');
    }
}
