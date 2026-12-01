<?php

namespace App\Http\Middleware;

use App\Models\Administrador;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('admin.id');

        if (! $adminId || ! Administrador::query()->whereKey($adminId)->exists()) {
            $request->session()->forget('admin.id');

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
