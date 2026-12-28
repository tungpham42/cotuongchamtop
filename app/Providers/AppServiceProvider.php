<?php

namespace App\Providers;

use App\Services\LocalizedUrlService;
use App\Services\XiangqiEngineService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use App\Contracts\BracketGeneratorInterface;
use App\Services\SingleEliminationBracketGenerator;
use App\Presenters\UserPresenter;
use App\Http\Middleware\RedirectPublicPathUrls;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use MltStephane\LaravelAnalytics\Models\Event as AnalyticsPackageEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Keep Laravel-generated URLs rooted at the application URL, never /public.
        // This also covers APP_URL and ASSET_URL values left over from project-root hosting.
        $config = $this->app['config'];
        $config->set('app.url', $this->stripPublicPrefix($config->get('app.url')));
        $config->set('app.asset_url', $this->stripPublicPrefix($config->get('app.asset_url')));

        $this->app->singleton(LocalizedUrlService::class);

        $this->app->singleton(XiangqiEngineService::class, function ($app) {
            return new XiangqiEngineService();
        });

        $this->app->bind(
            BracketGeneratorInterface::class,
            SingleEliminationBracketGenerator::class
        );
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // The analytics package stamps events with a UTC Carbon instance, while
        // the rest of its columns (and its queries) use the app timezone.
        if (class_exists(AnalyticsPackageEvent::class)) {
            AnalyticsPackageEvent::creating(function (AnalyticsPackageEvent $event) {
                $event->created_at = now();
            });
        }

        // Redirect /public/... and /index.php/... requests to the clean URL.
        if (! $this->app->runningInConsole()) {
            $this->app->make(HttpKernel::class)
                ->prependMiddleware(RedirectPublicPathUrls::class);
        }
        // If the web server exposes public/index.php through an internal rewrite,
        // Symfony may report /public as the request base URL. Force Laravel's
        // URL generator back to the real site root before views create links/assets.
        $rootUrl = rtrim(URL::to('/'), '/');
        $normalizedRootUrl = $this->stripPublicPrefix($rootUrl);

        if ($normalizedRootUrl !== $rootUrl) {
            URL::forceRootUrl($normalizedRootUrl);
        }

        // Strings of the Cờ úp page live in their own JSON files (lang/coup/{locale}.json)
        // so the big shared dictionaries don't have to change for it.
        $this->app['translator']->addJsonPath($this->app->langPath('coup'));
        // Same for the lobby's room tables (lang/lobby/{locale}.json).
        $this->app['translator']->addJsonPath($this->app->langPath('lobby'));

        View::composer('*', function ($view) {
            $user = Auth::user();
            $view->with('userPresenter', app(UserPresenter::class));
            $view->with('showAds', !($user && $user->hasAdsRemoved()));
        });
    }

    /**
     * Remove leading public path segments from a base URL.
     *
     * Only complete path segments are removed, so paths such as /publications
     * remain untouched. Repeated /public prefixes are collapsed as well.
     */
    private function stripPublicPrefix(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return $url;
        }

        return preg_replace('#/(?:public|index\.php)(?=/|$)#i', '', rtrim(trim($url), '/')) ?? $url;
    }
}
