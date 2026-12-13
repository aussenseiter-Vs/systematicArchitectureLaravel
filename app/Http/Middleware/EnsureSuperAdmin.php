<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['web', 'pkl', 'spmb', 'lms'] as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user instanceof User && $user->isSuperAdmin()) {
                Auth::shouldUse($guard);

                return $next($request);
            }
        }

        abort(403);
    }
}
