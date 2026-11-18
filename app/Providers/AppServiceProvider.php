<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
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
        // Pagination links ({{ $cities->links() }}) use Bootstrap 5 HTML.
        Paginator::useBootstrapFive();

        // In admin views:  @adminCan('cities', 'create') ... @endadminCan   shows the block only when the role allows it.
        Blade::if('adminCan', function (string $section, string $action) {
            return (bool) Auth::guard('admin')->user()?->hasPermission($section, $action);
        });

        // @adminSuper ... @endadminSuper   only for a Super Admin.
        Blade::if('adminSuper', function () {
            return (bool) Auth::guard('admin')->user()?->isSuper();
        });
    }
}
