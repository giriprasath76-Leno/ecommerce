<?php

namespace App\Support;

use App\Models\User;

final class LocalStaffAccess
{
    public static function allows(User $user): bool
    {
        $email = config('foundation.development_users.super_admin.email');

        return app()->isLocal()
            && is_string($email)
            && $email !== ''
            && strcasecmp($user->email, $email) === 0
            && $user->can('admin.access');
    }
}
