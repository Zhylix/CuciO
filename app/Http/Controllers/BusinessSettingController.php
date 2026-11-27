<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSettingController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->isOwner(), 403);

        $setting = BusinessSetting::current();

        return view('settings.business', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $validated = $request->validate([
            'business_name' => ['nullable', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        $setting = BusinessSetting::query()->first() ?? new BusinessSetting();
        $setting->fill($validated);
        $setting->save();

        return redirect()
            ->route('business-settings.edit')
            ->with('success', __('app.saved_successfully'));
    }
}
