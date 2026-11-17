<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\SiteSetting;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void {
        View::composer('*', function ($view) {
            $view->with('siteSettings', cache()->remember('evently_settings', 60, fn () =>
                \Illuminate\Support\Facades\Schema::hasTable('site_settings')
                ? SiteSetting::pluck('value', 'key')->toArray() : []));
        });
    }
}
