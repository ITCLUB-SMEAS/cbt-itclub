<?php

namespace App\Services\Turnstile;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TurnstileVerifier
{
    public const RESPONSE_FIELD = 'cf-turnstile-response';

    public function validate(Request $request, string $expectedAction): void
    {
        if (! $this->enabled()) {
            return;
        }

        $secretKey = config('services.turnstile.secret_key');

        if (! is_string($secretKey) || $secretKey === '') {
            Log::error('Cloudflare Turnstile is enabled but secret key is missing.');
            $this->recordFailure($request, $expectedAction, 'missing_secret');

            $this->fail();
        }

        $token = (string) $request->input(self::RESPONSE_FIELD, '');

        if ($token === '' || mb_strlen($token) > 2048) {
            $this->recordFailure($request, $expectedAction, 'missing_or_invalid_token');

            $this->fail();
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 5))
                ->connectTimeout((int) config('services.turnstile.connect_timeout', 3))
                ->post((string) config('services.turnstile.siteverify_url'), [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                    'idempotency_key' => (string) Str::uuid(),
                ]);
        } catch (Throwable $exception) {
            Log::warning('Cloudflare Turnstile validation request failed.', [
                'message' => $exception->getMessage(),
            ]);
            $this->recordFailure($request, $expectedAction, 'request_failed');

            $this->fail();
        }

        $payload = $response->json();

        if (! $response->ok() || ! is_array($payload) || ($payload['success'] ?? false) !== true) {
            Log::warning('Cloudflare Turnstile validation failed.', [
                'status' => $response->status(),
                'errors' => is_array($payload) ? ($payload['error-codes'] ?? []) : [],
            ]);
            $this->recordFailure($request, $expectedAction, 'siteverify_failed');

            $this->fail();
        }

        if (($payload['action'] ?? null) !== $expectedAction) {
            Log::warning('Cloudflare Turnstile action mismatch.', [
                'expected' => $expectedAction,
                'actual' => $payload['action'] ?? null,
            ]);
            $this->recordFailure($request, $expectedAction, 'action_mismatch');

            $this->fail();
        }

        $allowedHostnames = config('services.turnstile.allowed_hostnames', []);

        if (is_array($allowedHostnames) && $allowedHostnames !== [] && ! in_array($payload['hostname'] ?? null, $allowedHostnames, true)) {
            Log::warning('Cloudflare Turnstile hostname mismatch.', [
                'hostname' => $payload['hostname'] ?? null,
            ]);
            $this->recordFailure($request, $expectedAction, 'hostname_mismatch');

            $this->fail();
        }
    }

    private function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled')
            && filled(config('services.turnstile.site_key'));
    }

    private function fail(): never
    {
        throw ValidationException::withMessages([
            self::RESPONSE_FIELD => 'Verifikasi keamanan gagal. Silakan coba lagi.',
        ]);
    }

    private function recordFailure(Request $request, string $expectedAction, string $reason): void
    {
        AuditLog::record('turnstile.failed', null, 'Verifikasi Turnstile gagal.', [
            'action' => $expectedAction,
            'reason' => $reason,
            'ip' => $request->ip(),
        ]);
    }
}
