<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('id_pengguna') || !$request->session()->has('role')) {
            return redirect()->route('login');
        }

        if ($request->session()->get('role') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($request->session()->get('status', '') !== 'aktif') {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login', ['msg' => 'Akun Anda belum diaktifkan.']);
        }

        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}

