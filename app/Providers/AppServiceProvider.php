<?php

namespace App\Providers;

use App\Models\User;
use App\Services\MailSettingService;
use App\Support\Roles;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        config([
            'livewire.temporary_file_upload.rules' => ['nullable', 'file', 'max:51200'],
            'livewire.temporary_file_upload.max_upload_time' => 10,
        ]);

        Gate::before(function (User $user, string $ability) {
            if ($user->hasRole(Roles::SUPER_ADMIN)) {
                return true;
            }

            return null;
        });

        Gate::define('access-meta', fn (User $user) => $user->canAccessMeta());

        app(MailSettingService::class)->apply();
    }
}
