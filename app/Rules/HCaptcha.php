<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HCaptcha implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Please confirm you are not a robot.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://api.hcaptcha.com/siteverify', [
                    'secret' => config('services.hcaptcha.secret_key'),
                    'sitekey' => config('services.hcaptcha.site_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);
        } catch (ConnectionException $e) {
            Log::warning('hCaptcha verification unavailable', ['error' => $e->getMessage()]);
            $fail('We could not verify the request. Please try again.');

            return;
        }

        $result = $response->json();

        if (($result['success'] ?? false) !== true) {
            Log::info('hCaptcha rejected', [
                'errors' => $result['error-codes'] ?? [],
            ]);

            $fail('Our spam check did not pass. Please try again.');
        }
    }
}
