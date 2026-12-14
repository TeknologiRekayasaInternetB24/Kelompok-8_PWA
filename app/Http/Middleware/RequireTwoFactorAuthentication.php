<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.challenge', 'two-factor.verify', 'logout')) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            if ((int) $request->session()->get('two_factor_verified_user_id') !== (int) $user->getKey()) {
                $request->session()->put('url.intended', $request->fullUrl());

                return redirect()->route('two-factor.challenge');
            }

            return $next($request);
        }

        // Admin accounts must enroll in 2FA before accessing protected pages.
        if ($user->isAdmin() && ! $request->routeIs(
            'two-factor.settings',
            'two-factor.setup',
            'two-factor.confirm',
        )) {
            return redirect()->route('two-factor.settings')
                ->with('warning', 'Aktifkan autentikasi dua faktor terlebih dahulu untuk mengakses panel administrator.');
        }

        return $next($request);
    }
}
