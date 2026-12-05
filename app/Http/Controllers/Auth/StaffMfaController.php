<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class StaffMfaController
{
    public function show(Request $request, Google2FA $totp): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('admin.login');
        }

        $key = null;
        $uri = null;

        if ($user->getRawOriginal('totp_secret') === null) {
            abort_unless(app()->isLocal(), 403, 'Staff MFA must be provisioned by an administrator.');
            $encryptedKey = $request->session()->get('staff.enrollment');

            if ($encryptedKey === null) {
                $encryptedKey = Crypt::encryptString($totp->generateSecretKey(32));
                $request->session()->put('staff.enrollment', $encryptedKey);
            }

            $key = Crypt::decryptString($encryptedKey);
            $uri = $totp->getQRCodeUrl(config('app.name'), $user->email, $key);
        }

        return response()
            ->view('auth.mfa', ['enrollmentKey' => $key, 'enrollmentUri' => $uri])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function verify(Request $request, Google2FA $totp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('admin.login');
        }

        $limit = 'staff:mfa:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($limit, 6), 429);
        RateLimiter::hit($limit, 300);

        $data = $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);

        $accepted = DB::transaction(function () use ($request, $user, $data, $totp) {
            $locked = User::query()->lockForUpdate()->find($user->id);

            if (! $locked || $locked->auth_version !== $user->auth_version
                || ! $locked->hasPermission('admin.access')) {
                return null;
            }

            $secret = $locked->totp_secret;

            if ($secret === null) {
                $encryptedKey = $request->session()->get('staff.enrollment');

                if (! app()->isLocal() || $encryptedKey === null) {
                    return null;
                }

                $secret = Crypt::decryptString($encryptedKey);
                $locked->totp_secret = $secret;
            }

            $step = $totp->verifyKeyNewer($secret, $data['code'], $locked->totp_last_step ?? 0, 1);

            if (! is_int($step)) {
                return null;
            }

            $locked->totp_last_step = $step;
            $locked->save();

            return $locked;
        }, 3);

        if (! $accepted) {
            throw ValidationException::withMessages(['code' => 'Enter an unused code from your authenticator app.']);
        }

        RateLimiter::clear($limit);
        $request->session()->forget('staff');
        Auth::login($accepted);
        $request->session()->regenerate(true);
        $request->session()->put('identity.version', $accepted->auth_version);
        $request->session()->put('staff.verified', [$accepted->id, $accepted->auth_version]);

        return redirect()->route('admin');
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('staff.pending');

        if ($pending === null || $pending['expires_at'] <= now()->getTimestamp()) {
            $request->session()->forget('staff');

            return null;
        }

        $user = User::find($pending['user_id']);

        if (! $user || $pending['version'] !== $user->auth_version || ! $user->can('admin.access')) {
            $request->session()->forget('staff');

            return null;
        }

        return $user;
    }
}
