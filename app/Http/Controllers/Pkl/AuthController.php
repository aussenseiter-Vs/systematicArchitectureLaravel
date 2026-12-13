<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pkl\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        $user = Auth::guard('pkl')->user();

        if ($user instanceof User && $user->hasModuleAccess('pkl')) {
            return $this->destination($user);
        }

        return Inertia::render('pkl/auth/login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $guard = Auth::guard('pkl');
        $user = $guard->user();

        if ($user instanceof User && $user->hasModuleAccess('pkl')) {
            return $this->destination($user);
        }

        if ($guard->check()) {
            $guard->logoutCurrentDevice();
        }

        $request->authenticate();
        $request->session()->regenerate(true);
        $user = $guard->user();
        abort_unless($user instanceof User, 401);

        return $this->destination($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('pkl')->logoutCurrentDevice();
        $request->session()->regenerate(true);

        return to_route('pkl.login');
    }

    private function destination(User $user): RedirectResponse
    {
        return to_route($user->isSuperAdmin() ? 'admin.dashboard' : 'pkl.dashboard');
    }
}
