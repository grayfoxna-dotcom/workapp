<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $request->user()->currentAccessToken()?->delete();

                return response()->json([
                    'message' => 'Tài khoản đã bị vô hiệu hóa.',
                ], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tài khoản đã bị vô hiệu hóa.',
            ]);
        }

        return $next($request);
    }
}
