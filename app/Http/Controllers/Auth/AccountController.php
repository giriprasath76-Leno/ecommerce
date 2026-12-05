<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Commerce\CartService;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function register(Request $request, CartService $carts): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);

        $user = User::firstOrCreate(
            ['email' => Str::lower($data['email'])],
            ['name' => $data['name'], 'password' => $data['password']],
        );

        if (! $user->wasRecentlyCreated) {
            return redirect()->route('login')->with('status', 'Continue to sign in or request a password reset.');
        }

        $guestToken = $carts->guestToken($request, createIfMissing: false);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate(true);
        $request->session()->put('identity.version', $user->auth_version);
        if ($guestToken !== null) {
            $carts->mergeGuestCart($user, $guestToken);
            $request->session()->forget(CartService::SESSION_GUEST_KEY);
        }

        return redirect()->route('verification.notice');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('account');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return redirect()->route('verification.notice')->with('status', 'Verification email requested.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function requestPasswordReset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower($data['email']);
        $candidate = User::where('email', $email)->first();

        if ($candidate && ! $candidate->hasPermission('admin.access')) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('status', 'If the account is eligible, a password reset link will be sent.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);
        $data['email'] = Str::lower($data['email']);

        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                DB::transaction(function () use ($user, $password) {
                    $locked = User::query()->lockForUpdate()->findOrFail($user->id);

                    if ($locked->hasPermission('admin.access')) {
                        throw ValidationException::withMessages(['email' => __('passwords.token')]);
                    }

                    $locked->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                        'auth_version' => $locked->auth_version + 1,
                    ])->save();

                    event(new PasswordReset($locked));
                });
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return redirect()->route('login')->with('status', __('passwords.reset'));
    }

    private function passwordRules(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', PasswordRule::min(12),
            function (string $attribute, string $password, Closure $fail) {
                if (strlen($password) > 72 || str_contains($password, "\0")) {
                    $fail('The password must use at most 72 bytes and contain no null bytes.');
                }
            },
        ];
    }
}
