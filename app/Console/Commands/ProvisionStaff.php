<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class ProvisionStaff extends Command
{
    protected $signature = 'staff:provision {email} {name}';

    protected $description = 'Create an administrator with an authenticator key already enrolled by a trusted operator';

    public function handle(Google2FA $totp): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Use an interactive terminal with hidden input support.');

            return self::FAILURE;
        }

        $email = Str::lower(trim($this->argument('email')));
        $name = trim($this->argument('name'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255
            || $name === '' || strlen($name) > 255 || User::where('email', $email)->exists()) {
            $this->error('Provide a valid name and an unused staff email address.');

            return self::FAILURE;
        }

        $password = $this->secret('Staff password', false);
        $confirmedPassword = $this->secret('Confirm staff password', false);
        $key = $this->secret('Staff authenticator key (32-character Base32)', false);
        $code = $this->secret('Current six-digit authenticator code', false);

        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72
            || str_contains($password, "\0")
            || $password !== $confirmedPassword || ! is_string($key)
            || ! preg_match('/\A[A-Z2-7]{32}\z/', $key) || ! is_string($code)
            || ! preg_match('/\A[0-9]{6}\z/', $code) || ! $totp->verifyKey($key, $code, 1)) {
            $this->error('The password or authenticator enrollment could not be verified.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $name, $password, $key) {
            $role = Role::where('name', 'administrator')->firstOrFail();
            $user = User::create(['email' => $email, 'name' => $name, 'password' => $password]);
            $user->forceFill(['totp_secret' => $key, 'email_verified_at' => now()])->save();
            $user->roles()->attach($role);
        });

        $this->info('Administrator provisioned.');

        return self::SUCCESS;
    }
}
