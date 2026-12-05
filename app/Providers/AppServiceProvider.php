<?php

namespace App\Providers;

use App\Models\SolarInquiry;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        View::composer(['layouts.app', 'dashboard', 'inquiries.index'], function ($view) {
            $view->with('newInquiryCount', auth()->check()
                ? SolarInquiry::where('status', 'New')->count()
                : 0);
        });
    }
}
