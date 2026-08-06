<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! session()->has('admin.uid') || session('admin.role') !== 'admin') {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Please login with an admin account.',
            ]);
        }

        return $next($request);
    }
}
