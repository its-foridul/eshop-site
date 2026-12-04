<?php

namespace App\Services;

use App\Models\CustomerOtp;
use App\Models\Order;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Customer login with a one-time code sent by SMS. No password, no sign-up form:
 * the mobile number is the account. Guests can still order and track without logging in.
 */
class CustomerAuth
{
    private const SESSION_KEY = 'customer_phone';

    private const CODE_MINUTES = 5;

    private const MAX_TRIES = 5;

    public function __construct(private SmsService $sms, private Settings $settings) {}

    public function isAvailable(): bool
    {
        return $this->sms->isConfigured();
    }

    public function phone(): ?string
    {
        return session(self::SESSION_KEY);
    }

    public function check(): bool
    {
        return $this->phone() !== null;
    }

    /**
     * Send a 6-digit code to the number (at most one per minute and five per hour per number).
     */
    public function sendCode(string $phone): void
    {
        $minuteKey = 'otp-minute|'.$phone;
        $hourKey = 'otp-hour|'.$phone;

        if (RateLimiter::tooManyAttempts($minuteKey, 1)) {
            throw ValidationException::withMessages(['phone' => __('Please wait :seconds seconds before asking for a new code.', ['seconds' => bn_digits(RateLimiter::availableIn($minuteKey))])]);
        }

        if (RateLimiter::tooManyAttempts($hourKey, 5)) {
            throw ValidationException::withMessages(['phone' => __('Too many codes asked. Please try again later.')]);
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);

        $code = (string) random_int(100000, 999999);

        CustomerOtp::query()->where('phone', $phone)->whereNull('used_at')->update(['used_at' => now()]);
        CustomerOtp::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_MINUTES),
        ]);

        $this->sms->send($phone, $this->sms->render('otp', ['code' => $code]), 'otp');
    }

    /**
     * Check the code; on success the customer is logged in for this browser.
     */
    public function verify(string $phone, string $code): void
    {
        $otp = CustomerOtp::query()
            ->where('phone', $phone)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= self::MAX_TRIES) {
            throw ValidationException::withMessages(['code' => __('This code has expired. Please ask for a new one.')]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');

            throw ValidationException::withMessages(['code' => __('Wrong code. Please check the SMS and try again.')]);
        }

        $otp->update(['used_at' => now()]);
        session()->regenerate();
        session([self::SESSION_KEY => $phone]);
    }

    public function logout(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Name and address from the customer's latest order (to fill in checkout).
     *
     * @return array{name: string|null, address: string|null, area: string|null}
     */
    public function savedDetails(): array
    {
        $last = $this->check() ? Order::query()->where('phone', $this->phone())->latest('id')->first() : null;

        return [
            'name' => $last?->customer_name,
            'address' => $last?->address,
            'area' => $last?->delivery_area,
        ];
    }
}
