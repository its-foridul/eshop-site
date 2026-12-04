<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/**
 * Lets customers add the shop to their phone's home screen like an app (PWA).
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $settings = settings();
        $headerColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $settings->get('header_color')) ? $settings->get('header_color') : '#000000';
        $name = $settings->localized('site_name');

        return response()->json([
            'name' => $name,
            'short_name' => mb_strlen($name) > 12 ? strtok($name, ' ') : $name,
            'description' => $settings->localized('tagline'),
            'lang' => app()->getLocale(),
            'start_url' => '/?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => $headerColor,
            'icons' => $this->icons(),

            'shortcuts' => [
                ['name' => __('All products'), 'url' => '/shop'],
                ['name' => __('Cart'), 'url' => '/cart'],
                ['name' => __('Track order'), 'url' => '/track'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The shop's own icon from Settings, or the Ostad icon.
     *
     * @return list<array{src: string, sizes: string, type: string, purpose: string}>
     */
    private function icons(): array
    {
        $big = settings()->get('app_icon');
        $small = settings()->get('app_icon_small');

        if ($big && $small) {
            return [
                ['src' => asset('storage/'.$small), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('storage/'.$big), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ];
        }

        return [
            ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('icons/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];
    }

    /**
     * Shown by the app when the phone has no internet.
     */
    public function offline(): View
    {
        return view('offline');
    }
}
