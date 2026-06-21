<?php

/**
 * Trait condiviso che verifica la proprietà di una build prima di operazioni sensibili.
 * Impedisce a utenti Sanctum di accedere o modificare configurazioni PC altrui (403).
 */

namespace App\Http\Controllers\Concerns;

use App\Models\Build;
use Illuminate\Http\Request;

trait AuthorizesBuild
{
    protected function authorizeBuild(Request $request, Build $build): void
    {
        if ($request->user()->id !== $build->user_id) {
            abort(403, 'Unauthorized');
        }
    }
}
