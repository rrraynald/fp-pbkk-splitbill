<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** User yang dinonaktifkan admin langsung dikeluarkan dari sesi yang masih berjalan. */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }
            abort_if($request->expectsJson(), 403, 'Akun Anda nonaktif.');

            return redirect('/login')->withErrors(['email' => 'Akun Anda nonaktif.']);
        }

        return $next($request);
    }
}
