<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

final class SetApiContext
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $preferences = Validator::make($request->query(), [
            'locale' => ['sometimes', 'required', 'string', Rule::in(config('api.locales'))],
            'currency' => ['sometimes', 'required', 'string', Rule::in(config('api.currencies'))],
        ])->validate();

        $locale = $preferences['locale'] ?? config('api.default_locale');
        $currency = $preferences['currency'] ?? config('api.default_currency');
        $previousLocale = App::getLocale();

        $request->attributes->set('api.locale', $locale);
        $request->attributes->set('api.currency', $currency);
        App::setLocale($locale);

        try {
            return $next($request);
        } finally {
            App::setLocale($previousLocale);
        }
    }
}
