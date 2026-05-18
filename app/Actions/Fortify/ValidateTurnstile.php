<?php

namespace App\Actions\Fortify;

use App\Services\Turnstile\TurnstileVerifier;
use Closure;
use Illuminate\Http\Request;

class ValidateTurnstile
{
    public function __construct(
        private readonly TurnstileVerifier $turnstileVerifier
    ) {}

    public function __invoke(Request $request, Closure $next): mixed
    {
        $this->turnstileVerifier->validate($request, 'admin_login');

        return $next($request);
    }
}
