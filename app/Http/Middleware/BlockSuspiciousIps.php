<?php

namespace App\Http\Middleware;

use App\Services\Security\IpBlocker;
use Closure;
use Illuminate\Http\Request;

/** Pages de connexion, d'inscription et de mot de passe : refusees a une adresse IP bloquee (Services\Security\IpBlocker). */
class BlockSuspiciousIps
{
    public function __construct(private IpBlocker $blocker) {}

    public function handle(Request $request, Closure $next)
    {
        if ($this->blocker->isBlocked($request->ip())) {
            return response()->view('errors.429', [
                'message' => "Trop de connexions refusées depuis votre réseau. Réessayez plus tard, ou contactez l'établissement.",
            ], 429);
        }

        return $next($request);
    }
}
