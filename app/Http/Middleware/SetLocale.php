<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['en', 'rw'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale'));

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : config('app.fallback_locale'));

        return $next($request);
    }
}
