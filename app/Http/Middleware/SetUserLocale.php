<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;
        $supportedLocales = config('localization.supported', ['id', 'en']);

        App::setLocale(in_array($locale, $supportedLocales, true) ? $locale : config('app.locale', 'id'));

        return $next($request);
    }
}
