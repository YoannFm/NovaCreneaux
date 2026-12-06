<?php

namespace App\Http\Middleware;

use App\Services\Security\AccessDeniedLog;
use Closure;
use Illuminate\Http\Request;

/** Entree de l'administration : administrateurs et roles disposant d'au moins une permission. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->hasAdminAccess()) {
            AccessDeniedLog::record($request, "Compte sans accès à l'administration");
            return redirect('/');
        }

        return $next($request);
    }
}
