<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $availableLocales = array_keys(config('app.available_locales', []));
        $locale = $this->validLocale($request->session()->get('locale'), $availableLocales)
            ?? $this->validLocale($request->cookie('locale'), $availableLocales);

        if ($locale === null && $request->user() instanceof User) {
            $locale = $this->validLocale($request->user()->locale, $availableLocales);
        }

        if ($locale !== null) {
            App::setLocale($locale);
            $request->session()->put('locale', $locale);

            return $next($request);
        }

        $fallbackLocale = $this->validLocale(config('app.locale'), $availableLocales)
            ?? $this->validLocale(config('app.fallback_locale'), $availableLocales);

        if ($fallbackLocale !== null) {
            App::setLocale($fallbackLocale);
        }

        return $next($request);
    }

    /**
     * @param  array<int, string>  $availableLocales
     */
    private function validLocale(mixed $locale, array $availableLocales): ?string
    {
        return is_string($locale) && in_array($locale, $availableLocales, true)
            ? $locale
            : null;
    }
}
