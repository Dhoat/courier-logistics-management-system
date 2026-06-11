<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReCaptcha implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = env('RECAPTCHA_SECRET_KEY');

        // If recaptcha secret key is not configured, skip verification for local dev/testing
        if (empty($secret)) {
            return;
        }

        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

            $result = $response->json();

            if (!isset($result['success']) || !$result['success']) {
                Log::warning('reCAPTCHA validation failed', [
                    'ip' => request()->ip(),
                    'errors' => $result['error-codes'] ?? []
                ]);
                $fail('The reCAPTCHA verification failed. Please try again.');
                return;
            }

            // Enforce minimum score for reCAPTCHA v3 (default threshold is 0.5)
            if (isset($result['score']) && $result['score'] < 0.5) {
                Log::warning('reCAPTCHA score too low (suspicious activity)', [
                    'ip' => request()->ip(),
                    'score' => $result['score']
                ]);
                $fail('reCAPTCHA detected suspicious activity. Request blocked.');
            }

        } catch (\Exception $e) {
            Log::error('reCAPTCHA verification API error', [
                'message' => $e->getMessage()
            ]);
            $fail('Unable to verify reCAPTCHA at this time.');
        }
    }
}
