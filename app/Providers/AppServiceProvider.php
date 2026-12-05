<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Vite::useHotFile(storage_path('framework/vite.hot'));
        Gate::define('admin.access', fn (User $user): bool => $user->hasPermission('admin.access'));
    }
}
