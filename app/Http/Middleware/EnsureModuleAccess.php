<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module, string ...$roles): Response
    {
        abort_unless(in_array($module, ['pkl', 'spmb', 'lms'], true), 404);

        $user = Auth::guard($module)->user();

        abort_unless($user instanceof User && $user->is_active, 401);
        abort_unless($user->hasModuleAccess($module), 403);

        if ($roles !== []) {
            abort_unless($user->hasModuleRole($module, ...$roles), 403);
        }

        return $next($request);
    }
}
