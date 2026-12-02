<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the language the visitor picked (session), else the site default.
 */
class SetLocale
{
    public const SUPPORTED = ['bn', 'en'];

    public function __construct(private Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale') ?? $this->settings->get('default_locale');

        App::setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'bn');

        return $next($request);
    }
}
