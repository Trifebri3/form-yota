<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureEcosystemSessionValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $sid = $request->session()->get('form_oidc_sid');
            if ($sid && Cache::has("oidc_revoked_sid:{$sid}")) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('form.dashboard');
            }
        }

        return $next($request);
    }
}
