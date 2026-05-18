<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthStudent
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response|RedirectResponse)  $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // check if user is logged in
        $student = auth()->guard('student')->user();

        // if not, redirect to login page
        if (! $student) {
            return redirect('/');
        }

        // if user is logged in, continue to next middleware
        return $next($request);
    }
}
