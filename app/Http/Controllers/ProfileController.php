<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Response as InertiaResponse;

class ProfileController extends Controller
{
    public function edit(Request $request, string $module): InertiaResponse
    {
        $user = $this->userForModule($module);

        return inertia('profile/edit', [
            'moduleCode' => $module,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'avatarUrl' => $user->avatar === null
                    ? null
                    : Storage::disk('public')->url($user->avatar),
                'roles' => $user->roles()
                    ->whereHas('module', fn ($query) => $query->where('kode', $module))
                    ->orderBy('roles.nama')
                    ->pluck('roles.nama')
                    ->all(),
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(Request $request, string $module): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user = $this->userForModule($module);
        $user->name = $validated['name'];
        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request, string $module): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:'.$module],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $this->userForModule($module);
        $user->password = $validated['password'];
        $user->must_change_password = false;
        $user->save();

        return back()->with('status', 'Password berhasil diubah.');
    }

    public function updateAvatar(Request $request, string $module): RedirectResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $this->userForModule($module);
        $oldAvatar = $user->avatar;
        $newAvatar = $validated['avatar']->store('avatars', 'public');

        if (! is_string($newAvatar)) {
            return back()->withErrors(['avatar' => 'Gagal menyimpan foto, silakan coba lagi.']);
        }

        $user->avatar = $newAvatar;

        if (! $user->save()) {
            Storage::disk('public')->delete($newAvatar);

            return back()->withErrors(['avatar' => 'Gagal menyimpan foto, silakan coba lagi.']);
        }

        $this->deleteManagedAvatar($oldAvatar);

        return back()->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function deleteAvatar(string $module): RedirectResponse
    {
        $user = $this->userForModule($module);
        $oldAvatar = $user->avatar;
        $user->avatar = null;

        if (! $user->save()) {
            return back()->withErrors(['avatar' => 'Gagal menghapus foto, silakan coba lagi.']);
        }

        $this->deleteManagedAvatar($oldAvatar);

        return back()->with('status', 'Foto profil berhasil dihapus.');
    }

    private function userForModule(string $module): User
    {
        abort_unless(in_array($module, ['pkl', 'spmb', 'lms'], true), 404);

        $user = Auth::guard($module)->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function deleteManagedAvatar(?string $avatarPath): void
    {
        if ($avatarPath !== null && Str::startsWith($avatarPath, 'avatars/')) {
            Storage::disk('public')->delete($avatarPath);
        }
    }
}
