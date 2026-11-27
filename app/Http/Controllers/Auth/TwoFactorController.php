<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactorService
    ) {}

    public function settings(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isOwner(), 403);

        $pendingSecret = $request->session()->get('two_factor_pending_secret');
        if (! $user->hasTwoFactorEnabled() && ! $pendingSecret) {
            $pendingSecret = $this->twoFactorService->generateSecret();
            $request->session()->put('two_factor_pending_secret', $pendingSecret);
        }

        $provisioningUri = $pendingSecret
            ? $this->twoFactorService->getProvisioningUri($user->email, $pendingSecret)
            : null;
        $qrCodeSvg = $provisioningUri
            ? $this->twoFactorService->generateQrCodeSvg($provisioningUri)
            : null;

        return view('auth.two-factor-settings', compact('user', 'pendingSecret', 'provisioningUri', 'qrCodeSvg'));
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOwner(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $secret = (string) $request->session()->get('two_factor_pending_secret', '');
        if ($secret === '' || ! $this->twoFactorService->verifyCode($secret, $validated['code'])) {
            return back()->withErrors(['code' => __('auth.two_factor_invalid_code')]);
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_pending_secret');

        return back()->with('success', __('app.updated_successfully'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOwner(), 403);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('success', __('app.updated_successfully'));
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor:user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('two_factor:user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = User::findOrFail($userId);
        if (! $user->two_factor_secret || ! $this->twoFactorService->verifyCode($user->two_factor_secret, $validated['code'])) {
            return back()->withErrors(['code' => __('auth.two_factor_invalid_code')]);
        }

        $remember = (bool) $request->session()->pull('two_factor:remember', false);
        $request->session()->forget('two_factor:user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('locale', $user->locale);

        return redirect()->intended(route('dashboard'));
    }
}
