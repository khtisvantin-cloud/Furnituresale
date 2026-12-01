<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('auth.two_factor')) {
            if (Auth::check()) {
                Auth::logout();
            }

            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
