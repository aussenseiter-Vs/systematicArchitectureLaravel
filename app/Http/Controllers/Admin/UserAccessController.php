<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class UserAccessController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('roles.module')
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($builder) use ($query): void {
                    $builder->where('name', 'like', '%'.$query.'%')
                        ->orWhere('email', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isActive' => $user->is_active,
                'isSuperAdmin' => $user->is_super_admin,
                'rolesByModule' => $user->roles
                    ->groupBy(fn (Role $role): string => $role->module->kode)
                    ->map(fn ($roles) => $roles->pluck('nama')->values())
                    ->all(),
            ]);

        return inertia('admin/users/index', [
            'users' => $users,
            'filters' => ['q' => $query],
            'modules' => Module::query()->orderBy('nama')->get(['kode', 'nama']),
        ]);
    }

    public function create(): Response
    {
        return inertia('admin/users/create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_super_admin' => ['sometimes', 'boolean'],
        ]);

        $user = new User;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = $validated['password'];
        $user->is_active = true;
        $user->is_super_admin = (bool) ($validated['is_super_admin'] ?? false);
        $user->must_change_password = true;
        $user->save();

        return to_route('admin.users.access', $user)
            ->with('status', 'Pengguna berhasil dibuat. Atur role modulnya di bawah.');
    }

    public function edit(User $user): Response
    {
        return inertia('admin/users/access', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isSuperAdmin' => $user->is_super_admin,
            ],
            'modules' => Module::query()
                ->with(['roles' => fn ($query) => $query->orderBy('nama')])
                ->orderBy('nama')
                ->get()
                ->map(fn (Module $module): array => [
                    'id' => $module->id,
                    'code' => $module->kode,
                    'name' => $module->nama,
                    'roles' => $module->roles
                        ->map(fn (Role $role): array => [
                            'id' => $role->id,
                            'name' => $role->nama,
                        ])
                        ->all(),
                ])
                ->all(),
            'selectedRoleIds' => $user->roles()->pluck('roles.id')->all(),
            'activeSuperAdminCount' => User::query()
                ->where('is_super_admin', true)
                ->where('is_active', true)
                ->count(),
            'currentAdminId' => $this->currentAdmin()->id,
            'status' => session('status'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'is_super_admin' => ['sometimes', 'boolean'],
        ]);

        $currentAdmin = $this->currentAdmin();
        if (
            $user->id === $currentAdmin->id
            && array_key_exists('is_super_admin', $validated)
            && ! (bool) $validated['is_super_admin']
        ) {
            throw ValidationException::withMessages([
                'is_super_admin' => 'Anda tidak dapat mencabut status Super Admin dari akun yang sedang digunakan.',
            ]);
        }

        $roleIds = array_values(array_unique($validated['role_ids'] ?? []));
        $shouldBeSuperAdmin = $user->id === $currentAdmin->id
            ? true
            : (bool) ($validated['is_super_admin'] ?? false);

        DB::transaction(function () use ($currentAdmin, $roleIds, $shouldBeSuperAdmin, $user): void {
            $activeSuperAdminIds = User::query()
                ->where('is_super_admin', true)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            if (
                $activeSuperAdminIds->contains($user->id)
                && ! $shouldBeSuperAdmin
                && $activeSuperAdminIds->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'is_super_admin' => 'Status Super Admin tidak dapat dicabut karena ini satu-satunya Super Admin aktif.',
                ]);
            }

            $user->roles()->sync(
                collect($roleIds)->mapWithKeys(fn (int $roleId): array => [
                    $roleId => [
                        'assigned_by' => $currentAdmin->id,
                        'assigned_at' => now(),
                    ],
                ])->all(),
            );

            if ($user->id !== $currentAdmin->id) {
                $user->is_super_admin = $shouldBeSuperAdmin;
                $user->save();
            }
        });

        return to_route('admin.users.access', $user)
            ->with('status', 'Akses pengguna berhasil diperbarui.');
    }

    private function currentAdmin(): User
    {
        $user = Auth::guard('web')->user()
            ?? Auth::guard('pkl')->user()
            ?? Auth::guard('spmb')->user()
            ?? Auth::guard('lms')->user();

        abort_unless($user instanceof User && $user->isSuperAdmin(), 403);

        return $user;
    }
}
