<?php

use App\Services\Settings;

if (! function_exists('settings')) {
    function settings(): Settings
    {
        return app(Settings::class);
    }
}

if (! function_exists('bn_digits')) {
    /**
     * Show digits in Bangla (১২৩) when the site is in Bangla.
     */
    function bn_digits(string|int|float|null $value): string
    {
        $value = (string) $value;

        if (app()->getLocale() !== 'bn') {
            return $value;
        }

        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('money')) {
    /**
     * ৳1,250 (no paisa when it is a whole amount).
     */
    function money(float|int|string|null $amount): string
    {
        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) === 0.0 ? 0 : 2;

        return '৳'.bn_digits(number_format($amount, $decimals));
    }
}
