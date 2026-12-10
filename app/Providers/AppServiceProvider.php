<?php

namespace App\Providers;

use App\Support\DataContoh;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer(['components.layout.staf', 'staf.*'], function ($view) {
            $view->with('petugas', DataContoh::akun(session('akun_demo')));
        });

        Blade::if('admin', fn () => DataContoh::akun(session('akun_demo'))?->peran === 'Admin');
    }
}
