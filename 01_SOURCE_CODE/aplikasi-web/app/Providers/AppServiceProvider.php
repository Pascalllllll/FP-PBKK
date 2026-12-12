<?php

namespace App\Providers;

use App\Services\JwtAuth;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Auth::viaRequest('jwt', fn ($request) => app(JwtAuth::class)->user($request));
        View::composer(['components.layout.staf', 'staf.*'], function ($view) {
            $view->with('petugas', request()->user());
        });

        Blade::if('admin', fn () => request()->user()?->isAdmin() ?? false);
    }
}
