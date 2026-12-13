<?php

namespace App\Http\Controllers\Spmb\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('spmb/auth/login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if (! Auth::guard('spmb')->attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            $request->boolean('remember'),
        )) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak cocok.',
            ]);
        }

        $user = Auth::guard('spmb')->user();
        if (
            ! $user instanceof User
            || ! $user->is_active
            || (! $user->isSuperAdmin() && ! $user->hasModuleRole('spmb', 'admin'))
        ) {
            Auth::guard('spmb')->logout();

            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak memiliki akses administrator SPMB.',
            ]);
        }

        $request->session()->regenerate();

        if ($user->isSuperAdmin()) {
            return to_route('admin.dashboard');
        }

        return to_route('spmb.admin.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('spmb')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('spmb.login');
    }
}
