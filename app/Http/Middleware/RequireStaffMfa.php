<?php

namespace App\Http\Middleware;

use App\Support\LocalStaffAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStaffMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->can('admin.access'), 403);

        $verified = $request->session()->get('staff.verified');
        $valid = $verified === [$user->id, $user->auth_version]
            && $user->getRawOriginal('totp_secret') !== null;
        $local = $request->session()->get('staff.local') === [$user->id, $user->auth_version]
            && LocalStaffAccess::allows($user);

        if (! $valid && ! $local) {
            $request->session()->forget('staff.verified');

            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
