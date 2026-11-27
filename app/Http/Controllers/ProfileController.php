<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'locale' => $validated['locale'],
        ]);

        $request->session()->put('locale', $user->locale);

        return redirect()
            ->route('profile.edit')
            ->with('success', __('app.profile_updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $newPassword = (string) $request->validated('password');

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        if (Auth::guard('web')->check()) {
            Auth::logoutOtherDevices($newPassword);
        }

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties([
                'ip' => $request->ip(),
            ])
            ->log('password_changed');

        return redirect()
            ->route('profile.edit')
            ->with('success', __('app.password_updated'));
    }
}
