<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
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
            'current_password' => ['required', 'current_password'],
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

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        if (! $user->two_factor_secret || ! $this->twoFactorService->verifyCode($user->two_factor_secret, $validated['code'])) {
            return back()->withErrors(['code' => __('auth.two_factor_invalid_code')]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('success', __('app.updated_successfully'));
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if (! $this->hasValidPendingChallenge($request)) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        if (! $this->hasValidPendingChallenge($request)) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login');
        }

        $userId = (int) $request->session()->get('two_factor:user_id');
        $throttleKey = 'two-factor-challenge:' . $userId . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->clearPendingChallenge($request);

            return redirect()->route('login')->withErrors([
                'email' => __('auth.throttle', ['seconds' => $seconds]),
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = User::find($userId);
        if (! $user || ! $user->is_active || ! $user->two_factor_secret) {
            $this->clearPendingChallenge($request);

            return redirect()->route('login')->withErrors([
                'email' => __('app.account_inactive'),
            ]);
        }

        $matchedSlice = $this->twoFactorService->matchTimeSlice($user->two_factor_secret, $validated['code']);
        $replayCacheKey = 'two_factor:last_slice:' . $user->id;
        $lastUsedSlice = Cache::get($replayCacheKey);

        if ($matchedSlice === null || ($lastUsedSlice !== null && $matchedSlice <= (int) $lastUsedSlice)) {
            RateLimiter::hit($throttleKey, 300);

            return back()->withErrors(['code' => __('auth.two_factor_invalid_code')]);
        }

        RateLimiter::clear($throttleKey);
        Cache::put($replayCacheKey, $matchedSlice, now()->addMinutes(2));

        $remember = (bool) $request->session()->pull('two_factor:remember', false);
        $this->clearPendingChallenge($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('locale', $user->locale);

        return redirect()->intended(route('dashboard'));
    }

    private function hasValidPendingChallenge(Request $request): bool
    {
        if (! $request->session()->has('two_factor:user_id')) {
            return false;
        }

        $expiresAt = $request->session()->get('two_factor:expires_at');

        return $expiresAt === null || (int) $expiresAt >= now()->timestamp;
    }

    private function clearPendingChallenge(Request $request): void
    {
        $request->session()->forget([
            'two_factor:user_id',
            'two_factor:remember',
            'two_factor:expires_at',
        ]);
    }
}
