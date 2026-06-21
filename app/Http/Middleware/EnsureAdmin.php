<?php

/**
 * Middleware che restringe le rotte API StackPC agli utenti con flag is_admin.
 * Restituisce 403 JSON se la richiesta Sanctum non proviene da un amministratore.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_admin) {
            return response()->json([
                'message' => 'Admin access required.',
            ], 403);
        }

        return $next($request);
    }
}
