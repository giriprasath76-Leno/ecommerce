<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RevokeIdentitySessions extends Command
{
    protected $signature = 'identity:revoke-sessions {email}';

    protected $description = 'Require fresh sign-in in existing sessions for the specified account';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $updated = User::where('email', $email)
            ->increment('auth_version', 1, ['remember_token' => Str::random(60)]);

        if (! $updated) {
            $this->error('Account not found.');

            return self::FAILURE;
        }

        $this->info('Existing sessions revoked.');

        return self::SUCCESS;
    }
}
