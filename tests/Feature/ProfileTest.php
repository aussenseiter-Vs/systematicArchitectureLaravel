<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the authenticated user profile in the selected module', function (string $module) {
    $user = User::factory()->create(['is_super_admin' => true]);

    $response = $this->actingAs($user, $module)->get(route($module.'.profile.edit'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profile/edit')
            ->where('moduleCode', $module)
            ->where('user.email', $user->email)
            ->where('user.avatarUrl', null)
            ->etc());
})->with([
    'PKL' => 'pkl',
    'SPMB' => 'spmb',
    'LMS' => 'lms',
]);

it('denies profile access to a guest', function () {
    $response = $this->get(route('pkl.profile.edit'));

    $response->assertUnauthorized();
});

it('updates only the authenticated user name', function () {
    $user = User::factory()->create(['is_super_admin' => true]);
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user, 'pkl')
        ->put(route('pkl.profile.update'), ['name' => 'Updated Name']);

    $response->assertRedirect()
        ->assertSessionHas('status', 'Profil berhasil diperbarui.');
    expect($user->refresh()->name)->toBe('Updated Name');
    expect($otherUser->refresh()->name)->not->toBe('Updated Name');
});

it('updates the password and clears the required password change flag', function () {
    $user = User::factory()->create([
        'is_super_admin' => true,
        'must_change_password' => true,
        'password' => 'current-password',
    ]);

    $response = $this->actingAs($user, 'pkl')->put(route('pkl.profile.password'), [
        'current_password' => 'current-password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertRedirect()
        ->assertSessionHas('status', 'Password berhasil diubah.');
    expect($user->refresh()->must_change_password)->toBeFalse();
    expect(password_verify('new-secure-password', $user->password))->toBeTrue();
});

it('does not update the password when the current password is wrong', function () {
    $user = User::factory()->create([
        'is_super_admin' => true,
        'password' => 'current-password',
    ]);

    $response = $this->actingAs($user, 'pkl')->put(route('pkl.profile.password'), [
        'current_password' => 'wrong-password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertSessionHasErrors('current_password');
    expect(password_verify('current-password', $user->refresh()->password))->toBeTrue();
});

it('replaces the avatar and removes the previous managed file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/previous.png', 'previous avatar');
    $user = User::factory()->create([
        'is_super_admin' => true,
        'avatar' => 'avatars/previous.png',
    ]);

    $response = $this->actingAs($user, 'pkl')->post(route('pkl.profile.avatar'), [
        'avatar' => UploadedFile::fake()->createWithContent(
            'portrait.png',
            base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jZxoAAAAASUVORK5CYII=',
                true,
            ) ?: '',
        ),
    ]);

    $response->assertRedirect()
        ->assertSessionHas('status', 'Foto profil berhasil diperbarui.');

    $avatarPath = $user->refresh()->avatar;
    expect($avatarPath)->toStartWith('avatars/');
    Storage::disk('public')->assertExists($avatarPath);
    Storage::disk('public')->assertMissing('avatars/previous.png');
});

it('rejects a non-image avatar without changing the saved avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create([
        'is_super_admin' => true,
        'avatar' => 'avatars/previous.png',
    ]);

    $response = $this->actingAs($user, 'pkl')->post(route('pkl.profile.avatar'), [
        'avatar' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
    ]);

    $response->assertSessionHasErrors('avatar');
    expect($user->refresh()->avatar)->toBe('avatars/previous.png');
    Storage::disk('public')->assertDirectoryEmpty('avatars');
});

it('deletes the authenticated user avatar file and clears its path', function () {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/profile.png', 'avatar');
    $user = User::factory()->create([
        'is_super_admin' => true,
        'avatar' => 'avatars/profile.png',
    ]);

    $response = $this->actingAs($user, 'pkl')->delete(route('pkl.profile.avatar.delete'));

    $response->assertRedirect()
        ->assertSessionHas('status', 'Foto profil berhasil dihapus.');
    expect($user->refresh()->avatar)->toBeNull();
    Storage::disk('public')->assertMissing('avatars/profile.png');
});
