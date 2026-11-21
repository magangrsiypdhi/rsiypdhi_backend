<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Recaptcha implements ValidationRule
{
    public function __construct(
        protected string $action,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Please confirm you are not a robot.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);
        } catch (ConnectionException $e) {
            dump($e->getMessage());
            Log::warning('reCAPTCHA verification unavailable', ['error' => $e->getMessage()]);
            $fail('We could not verify the request. Please try again.');

            return;
        }

        $result = $response->json();

        $passed = ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === $this->action
            && ($result['score'] ?? 0) >= config('services.recaptcha.min_score');

        if (! $passed) {
            Log::info('reCAPTCHA rejected', [
                'action' => $result['action'] ?? null,
                'score' => $result['score'] ?? null,
                'errors' => $result['error-codes'] ?? [],
            ]);

            $fail('Our spam check did not pass. Please try again.');
        }
    }
}
