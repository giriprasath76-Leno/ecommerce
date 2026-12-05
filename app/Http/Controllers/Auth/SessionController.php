<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Commerce\CartService;
use App\Support\LocalStaffAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;

class SessionController
{
    public function showCustomer(): View
    {
        return view('auth.login', ['staff' => false]);
    }

    public function showStaff(): View
    {
        return view('auth.login', ['staff' => true]);
    }

    public function loginCustomer(Request $request, CartService $carts): RedirectResponse
    {
        $user = $this->checkCredentials($request, staff: false);
        $guestToken = $carts->guestToken($request, createIfMissing: false);
        $request->session()->forget('staff');
        Auth::login($user);
        $request->session()->regenerate(true);
        $request->session()->put('identity.version', $user->auth_version);
        if ($guestToken !== null) {
            $carts->mergeGuestCart($user, $guestToken);
            $request->session()->forget(CartService::SESSION_GUEST_KEY);
        }

        return redirect()->route('account');
    }

    public function beginStaffLogin(Request $request): RedirectResponse
    {
        $user = $this->checkCredentials($request, staff: true);

        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if (LocalStaffAccess::allows($user)) {
            Auth::login($user);
            $request->session()->regenerate(true);
            $request->session()->put('identity.version', $user->auth_version);
            $request->session()->put('staff.local', [$user->id, $user->auth_version]);

            return redirect()->route('admin');
        }

        $request->session()->put('staff.pending', [
            'user_id' => $user->id,
            'version' => $user->auth_version,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
        ]);

        return redirect()->route('admin.mfa');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function checkCredentials(Request $request, bool $staff): User
    {
        $input = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = Str::lower($input['email']);
        $key = 'login:'.hash('sha256', $email.'|'.$request->ip());

        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);

        $user = (new Timebox)->call(function () use ($email, $input, $staff) {
            $user = User::where('email', $email)->first();

            if (! $user || strlen($input['password']) > 72 || str_contains($input['password'], "\0")
                || ! Hash::check($input['password'], $user->password)
                || $staff !== $user->hasPermission('admin.access')) {
                return null;
            }

            if (Hash::needsRehash($user->password)) {
                $user->forceFill(['password' => $input['password']])->save();
            }

            return $user;
        }, 350_000);

        if (! $user) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);

        return $user;
    }
}
