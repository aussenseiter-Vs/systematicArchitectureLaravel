<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): Response|RedirectResponse
    {
        $user = Auth::guard('pkl')->user();
        abort_unless($user instanceof User, 401);

        if ($user->isSuperAdmin()) {
            return to_route('admin.dashboard');
        }

        $roles = $user->roles()->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))
            ->orderBy('roles.nama')->get(['roles.kode', 'roles.nama']);
        $isAdmin = $roles->contains('kode', 'admin');
        $approvalRoles = ['wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan'];
        $accounts = User::query()->where('is_active', true)
            ->whereHas('roles.module', fn ($query) => $query->where('kode', 'pkl'));

        return Inertia::render('pkl/dashboard', [
            'account' => ['name' => $user->name, 'mustChangePassword' => $user->must_change_password],
            'roles' => $roles->map(fn (Role $role): array => ['code' => $role->kode, 'name' => $role->nama]),
            'canManage' => $isAdmin,
            'canApprove' => $roles->contains(fn (Role $role): bool => in_array($role->kode, $approvalRoles, true)),
            'statistics' => $isAdmin ? [
                'activeAccounts' => (clone $accounts)->count(),
                'approvers' => $accounts->whereHas('roles', fn ($query) => $query
                    ->whereHas('module', fn ($module) => $module->where('kode', 'pkl'))
                    ->whereIn('kode', $approvalRoles))->count(),
            ] : null,
        ]);
    }
}
