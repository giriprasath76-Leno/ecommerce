<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(['name' => 'admin.access']);
        $role = Role::firstOrCreate(['name' => 'administrator']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        if (! app()->isLocal()) {
            return;
        }

        DB::transaction(function () use ($role) {
            $this->createDevelopmentUser('super_admin', 'Local Super Admin', $role);
            $this->createDevelopmentUser('admin', 'Development Administrator', $role);
            $this->createDevelopmentUser('customer', 'Development Customer');
        });

        $this->call([
            SyntheticCatalogueSeeder::class,
            SyntheticCommerceSeeder::class,
        ]);
    }

    private function createDevelopmentUser(string $type, string $name, ?Role $role = null): void
    {
        $email = config("foundation.development_users.{$type}.email");
        $password = config("foundation.development_users.{$type}.password");

        if (blank($email) && blank($password)) {
            return;
        }

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException("Configure a valid development {$type} email and a 12–72 byte password.");
        }

        $user = User::firstOrCreate(
            ['email' => Str::lower($email)],
            ['name' => $name, 'password' => $password],
        );

        if (! $user->wasRecentlyCreated) {
            if ($role && ! $user->hasPermission('admin.access')) {
                throw new RuntimeException('The development admin email belongs to an existing unprivileged account.');
            }

            return;
        }

        $user->markEmailAsVerified();

        if ($role) {
            $user->roles()->attach($role);
        }
    }
}
