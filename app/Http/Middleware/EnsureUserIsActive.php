<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (strtolower((string) $request->user()?->statut_user) !== 'actif') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l’administrateur.'], 403);
        }

        return $next($request);
    }
}
