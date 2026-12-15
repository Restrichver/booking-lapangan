<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return redirect()->route('filament.admin.auth.login');
        }

        $allowedRoles = ['admin', 'manager', 'staff_operasional', 'kasir'];

        if (!$request->user()->hasAnyRole($allowedRoles)) {
            abort(403, 'Anda tidak memiliki akses ke halaman admin.');
        }

        return $next($request);
    }
}
