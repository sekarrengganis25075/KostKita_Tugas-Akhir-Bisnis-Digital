<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Produksi (Vercel) selalu lewat HTTPS; tanpa ini link CSS/JS bisa dibuat http:// dan diblokir browser.
        if ($this->app->environment('production') || env('VERCEL')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('pagination.kostkita');
        Paginator::defaultSimpleView('pagination.kostkita');

        // @rupiah($angka) -> Rp1.200.000
        Blade::directive('rupiah', fn ($expression) => "<?php echo \\App\\Support\\Format::rupiah($expression); ?>");
        // Data umum untuk layout & kartu kost (dihitung sekali per request)
        View::composer(['layouts.app', 'components.listing-card'], function ($view) {
            $req = request();
            $ctx = $req->attributes->get('_kk_ctx');

            if ($ctx === null) {
                $user = auth()->user();
                $ctx = [
                    'favoriteIds' => $user && $user->isStudent() ? $user->favorites()->pluck('listings.id')->all() : [],
                    'compareIds'  => $req->hasSession() ? $req->session()->get('compare', []) : [],
                    'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
                ];
                $req->attributes->set('_kk_ctx', $ctx);
            }

            $view->with($ctx);
        });

        Blade::directive('distance', fn ($expression) => "<?php echo \\App\\Support\\Format::distance($expression); ?>");
    }
}
