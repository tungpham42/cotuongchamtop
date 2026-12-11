<?php

namespace App\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;

class LocalizedUrlService
{
    public function supportedLocales(): array
    {
        return config('locales.supported', ['vi']);
    }

    public function defaultLocale(): string
    {
        return config('locales.default', 'vi');
    }

    public function isSupported(string $locale): bool
    {
        return in_array($locale, $this->supportedLocales(), true);
    }

    public function path(string $key, array $parameters = [], ?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $configuredPaths = config('locales.paths', []);
        $paths = $configuredPaths[$key] ?? null;

        if (!is_array($paths)) {
            throw new InvalidArgumentException("Localized path [{$key}] is not configured.");
        }

        $path = $paths[$locale] ?? $paths[$this->defaultLocale()] ?? null;

        if ($path === null) {
            throw new InvalidArgumentException("Localized path [{$key}] has no path for locale [{$locale}].");
        }

        foreach ($parameters as $name => $value) {
            $path = str_replace('{' . $name . '}', $value, $path);
        }

        return $path === '/' ? '/' : '/' . ltrim($path, '/');
    }

    public function url(string $key, array $parameters = [], ?string $locale = null): string
    {
        return url($this->path($key, $parameters, $locale));
    }

    public function alternatePaths(string $key, array $parameters = []): array
    {
        $paths = [];

        foreach ($this->supportedLocales() as $locale) {
            $paths[$locale] = $this->path($key, $parameters, $locale);
        }

        return $paths;
    }

    public function alternateUrls(string $key, array $parameters = []): array
    {
        $urls = [];

        foreach ($this->supportedLocales() as $locale) {
            $urls[$locale] = $this->url($key, $parameters, $locale);
        }

        return $urls;
    }

    /**
     * Same as alternatePaths(), but lets each locale supply its own route
     * parameters instead of reusing one shared set.
     *
     * This matters whenever a route parameter is itself translated — e.g. an
     * article slug that differs per ArticleTranslation. Reusing the current
     * locale's slug for every other locale (as alternatePaths() does) would
     * build a link that 404s or points at the wrong record.
     *
     * @param array<string, array<string, mixed>> $parametersByLocale Route
     *        parameters keyed by locale. A locale missing from this array
     *        falls back to the default locale's parameters.
     */
    public function alternatePathsForLocales(string $key, array $parametersByLocale): array
    {
        $paths = [];

        foreach ($this->supportedLocales() as $locale) {
            $parameters = $parametersByLocale[$locale]
                ?? $parametersByLocale[$this->defaultLocale()]
                ?? [];

            $paths[$locale] = $this->path($key, $parameters, $locale);
        }

        return $paths;
    }

    public function alternateUrlsForLocales(string $key, array $parametersByLocale): array
    {
        $urls = [];

        foreach ($this->alternatePathsForLocales($key, $parametersByLocale) as $locale => $path) {
            $urls[$locale] = url($path);
        }

        return $urls;
    }

    public function detectLocaleFromPath(string $path): string
    {
        $firstSegment = Str::of($path)->trim('/')->explode('/')->first();

        if ($firstSegment && $this->isSupported($firstSegment)) {
            return $firstSegment;
        }

        // Cờ úp pages and rooms start with the locale's 'coup.play' slug
        $coupLocale = array_search($firstSegment, config('locales.paths', [])['coup.play'] ?? [], true);

        if ($coupLocale !== false) {
            return $coupLocale;
        }

        $legacyRoomLocales = [
            'room' => 'en',
            'rumu' => 'ja',
            'bang' => 'ko',
            'fangjian' => 'zh',
            'phong' => 'vi',
            'raum' => 'de',
            'salon' => 'fr',
            'sala' => 'es',
            'komnata' => 'ru',
        ];

        return $legacyRoomLocales[$firstSegment] ?? $this->defaultLocale();
    }
}
