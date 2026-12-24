<?php

namespace App\Providers;

use App\AdminMetrics;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $view->with('adminAttention', (new AdminMetrics)->attention());
        });
    }
}
