<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $setting = BusinessSetting::query()->first() ?? new BusinessSetting();
        $logoPath = ImageStorage::replace(
            $setting->logo_path,
            $request->file('logo'),
            $request->boolean('remove_image'),
            'logos'
        );

        $setting->fill(Arr::except($validated, ['logo', 'remove_image']));
        $setting->logo_path = $logoPath;
        $setting->save();

        return redirect()
            ->route('business-settings.edit')
            ->with('success', __('app.saved_successfully'));
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $setting = BusinessSetting::query()->first();

        if ($setting && $setting->logo_path) {
            ImageStorage::delete($setting->logo_path);
            $setting->logo_path = null;
            $setting->save();
        }

        return redirect()
            ->route('business-settings.edit')
            ->with('success', __('app.deleted_successfully'));
    }
}
