<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        if (!$user->isActive()) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Akun Anda tidak aktif.');
        }

        if (empty($roles) || in_array($user->role, $roles)) {
            return $next($request);
        }

        // Redirect to their default dashboard based on their role
        $redirectRoute = match ($user->role) {
            'admin' => 'admin.dashboard',
            'manager' => 'manager.dashboard',
            'kasir' => 'pos.console',
            default => 'login',
        };

        if ($request->expectsJson()) {
            return response()->json(['error' => 'Unauthorized access.'], 403);
        }

        return redirect()->route($redirectRoute)->with('error', 'Anda tidak memiliki hak akses untuk halaman tersebut.');
    }
}
