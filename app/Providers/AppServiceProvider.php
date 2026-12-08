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
        // If the web server exposes public/index.php through an internal rewrite,
        // Symfony may report /public as the request base URL. Force Laravel's
        // URL generator back to the real site root before views create links/assets.
        $rootUrl = rtrim(URL::to('/'), '/');
        $normalizedRootUrl = $this->stripPublicPrefix($rootUrl);

        if ($normalizedRootUrl !== $rootUrl) {
            URL::forceRootUrl($normalizedRootUrl);
        }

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
