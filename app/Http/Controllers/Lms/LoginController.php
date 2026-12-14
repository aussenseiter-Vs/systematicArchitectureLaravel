<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        $user = Auth::guard('lms')->user();

        if ($user instanceof User && $user->hasModuleAccess('lms')) {
            return $this->dashboardRedirect($user);
        }

        return Inertia::render('lms/login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $login = trim($credentials['login']);
        $remember = $request->boolean('remember');

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $authenticated = Auth::guard('lms')->attempt([
                'email' => $login,
                'password' => $credentials['password'],
            ], $remember);

            if (! $authenticated) {
                return $this->invalidCredentials($request);
            }

            $user = Auth::guard('lms')->user();
        } else {
            $student = Student::query()
                ->with('user')
                ->where('nis', $login)
                ->where('is_active', true)
                ->first();
            $user = $student?->user;

            if (! $user instanceof User || ! Hash::check($credentials['password'], $user->password)) {
                return $this->invalidCredentials($request);
            }

            Auth::guard('lms')->login($user, $remember);
        }

        if (! $user instanceof User || ! $user->hasModuleAccess('lms')) {
            Auth::guard('lms')->logout();

            return back()
                ->withErrors(['login' => 'Akun ini tidak memiliki akses ke LMS.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        return $this->dashboardRedirect($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('lms')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('lms.entry');
    }

    private function invalidCredentials(Request $request): RedirectResponse
    {
        return back()
            ->withErrors(['login' => 'Email/NIS atau kata sandi salah.'])
            ->onlyInput('login');
    }

    private function dashboardRedirect(User $user): RedirectResponse
    {
        return $user->isSuperAdmin()
            ? to_route('admin.dashboard')
            : to_route('lms.dashboard');
    }
}
