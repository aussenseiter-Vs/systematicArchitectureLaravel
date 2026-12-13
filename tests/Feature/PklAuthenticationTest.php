<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite();
});

function pklAccount(string $role = 'admin', array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->roles()->attach(Role::query()->where('kode', $role)
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))->firstOrFail());

    return $user;
}

it('shows the public PKL login form without exposing credentials', function () {
    $this->get(route('pkl.login'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('pkl/auth/login')->where('auth.user', null));
});

it('authenticates every supported PKL role only into the PKL guard', function (string $role) {
    $user = pklAccount($role);

    $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('pkl.dashboard')->assertSessionHasNoErrors()
        ->assertSessionHas(Auth::guard('pkl')->getName(), $user->id);

    $this->assertAuthenticatedAs($user, 'pkl');
    $this->assertGuest('web');
    $this->assertGuest('lms');
    $this->assertGuest('spmb');
})->with(['admin', 'wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan']);

it('rotates the session and CSRF token after login', function () {
    $user = pklAccount();
    $this->withSession(['_token' => 'before-login']);
    $oldSessionId = session()->getId();

    $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('pkl.dashboard');

    expect(session()->getId())->not->toBe($oldSessionId);
    expect(session()->token())->not->toBe('before-login');
});

it('uses one generic error for bad passwords inactive accounts and missing module access', function (string $scenario) {
    $user = match ($scenario) {
        'inactive' => pklAccount(attributes: ['is_active' => false]),
        'other-module' => User::factory()->create(),
        default => pklAccount(),
    };
    if ($scenario === 'other-module') {
        $user->roles()->attach(Role::query()->where('kode', 'admin')
            ->whereHas('module', fn ($query) => $query->where('kode', 'lms'))->firstOrFail());
    }

    $this->from(route('pkl.login'))->post(route('pkl.login.process'), [
        'email' => $scenario === 'unknown' ? 'unknown@example.test' : $user->email,
        'password' => $scenario === 'wrong-password' ? 'incorrect' : 'password',
    ])->assertRedirectToRoute('pkl.login')
        ->assertSessionHasErrors(['email' => 'Email atau sandi salah, atau akun tidak memiliki akses PKL.'])
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest('pkl');
})->with(['wrong-password', 'inactive', 'other-module', 'unknown']);

it('validates login input without flashing passwords', function (array $input, array $fields) {
    $this->post(route('pkl.login.process'), $input)
        ->assertSessionHasErrors($fields)->assertSessionMissing('_old_input.password');
    $this->assertGuest('pkl');
})->with([
    [[], ['email', 'password']],
    [['email' => 'invalid', 'password' => 'password'], ['email']],
    [['email' => 'admin@example.test', 'password' => ['invalid']], ['password']],
]);

it('locks out repeated failures and permits login after the cooldown', function () {
    $this->freezeTime();
    $user = pklAccount();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
    }
    $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.']);
    $this->assertGuest('pkl');
    $this->travel(61)->seconds();
    $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('pkl.dashboard');
    $this->assertAuthenticatedAs($user, 'pkl');
});

it('clears the failed attempt counter after successful authentication', function () {
    $user = pklAccount();
    $key = 'pkl-login:'.hash('sha256', strtolower($user->email).'|127.0.0.1');
    RateLimiter::hit($key, 60);
    $this->post(route('pkl.login.process'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirectToRoute('pkl.dashboard');
    expect(RateLimiter::attempts($key))->toBe(0);
});

it('limits login requests per IP even when emails change', function () {
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $this->post(route('pkl.login.process'), ['email' => 'invalid'])
            ->assertSessionHasErrors(['email', 'password']);
    }
    $this->post(route('pkl.login.process'), ['email' => 'another@example.test', 'password' => 'password'])
        ->assertTooManyRequests();
});

it('redirects super admins to the shared panel even with another web account signed in', function () {
    $webUser = User::factory()->create();
    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($webUser, 'web')
        ->post(route('pkl.login.process'), ['email' => $superAdmin->email, 'password' => 'password'])
        ->assertRedirectToRoute('admin.dashboard');
    $this->get(route('admin.dashboard'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.user.id', $superAdmin->id));
});

it('redirects authenticated PKL users away from login without switching identities', function () {
    $user = pklAccount();
    $other = pklAccount();
    $this->actingAs($user, 'pkl')->get(route('pkl.login'))->assertRedirectToRoute('pkl.dashboard');
    $this->post(route('pkl.login.process'), ['email' => $other->email, 'password' => 'password'])
        ->assertRedirectToRoute('pkl.dashboard');
    $this->assertAuthenticatedAs($user, 'pkl');
});

it('denies dashboard requests without an active PKL session and role', function () {
    $this->get(route('pkl.dashboard'))->assertUnauthorized();
    $lmsOnly = User::factory()->create();
    $this->actingAs($lmsOnly, 'lms')->get(route('pkl.dashboard'))->assertUnauthorized();
    $this->actingAs($lmsOnly, 'pkl')->get(route('pkl.dashboard'))->assertForbidden();
    $this->actingAs(pklAccount(attributes: ['is_active' => false]), 'pkl')
        ->get(route('pkl.dashboard'))->assertUnauthorized();
});

it('shows admin statistics without leaking other modules or counting a multi-role approver twice', function () {
    $admin = pklAccount();
    $approver = pklAccount('wali_kelas');
    $approver->roles()->attach(Role::query()->where('kode', 'guru_bk')
        ->whereHas('module', fn ($query) => $query->where('kode', 'pkl'))->firstOrFail());
    pklAccount('wali_kelas', ['is_active' => false]);
    User::factory()->create();

    $this->actingAs($admin, 'pkl')->get(route('pkl.dashboard'))
        ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('pkl/dashboard')->where('canManage', true)->where('canApprove', false)
        ->where('statistics.activeAccounts', 2)->where('statistics.approvers', 1));
});

it('shows approval roles without admin statistics or unrelated account data', function (string $role) {
    $user = pklAccount($role);
    $webUser = User::factory()->create();
    $this->actingAs($webUser, 'web');
    Auth::guard('pkl')->login($user);
    $this->get(route('pkl.dashboard'))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('account.name', $user->name)->where('auth.user.id', $user->id)
            ->where('canManage', false)->where('canApprove', true)
            ->where('statistics', null)->where('roles.0.code', $role)
            ->missing('auth.user.password')->missing('auth.user.remember_token'));
})->with(['wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan']);

it('reflects role revocation and the password reset reminder', function () {
    $user = pklAccount(attributes: ['must_change_password' => true]);
    $this->actingAs($user, 'pkl')->get(route('pkl.dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('account.mustChangePassword', true));
    $user->roles()->detach();
    $this->get(route('pkl.dashboard'))->assertForbidden();
});

it('redirects super admins who directly visit the PKL dashboard', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'pkl')
        ->get(route('pkl.dashboard'))->assertRedirectToRoute('admin.dashboard');
});

it('does not elevate PKL module roles to the super-admin panel', function (string $role) {
    $this->actingAs(pklAccount($role), 'pkl')
        ->get(route('admin.dashboard'))->assertForbidden();
})->with(['admin', 'wali_kelas', 'guru_bk', 'kesiswaan', 'kepala_jurusan']);

it('logs out only PKL rotates session credentials and retains other guard sessions', function () {
    $pklUser = pklAccount();
    $otherUser = User::factory()->create();
    $this->withSession(['_token' => 'before-logout', 'unrelated' => 'retained']);
    Auth::guard('lms')->login($otherUser);
    Auth::guard('pkl')->login($pklUser);
    $oldSessionId = session()->getId();
    $oldToken = session()->token();

    $this->post(route('pkl.logout'))->assertRedirectToRoute('pkl.login')
        ->assertSessionMissing(Auth::guard('pkl')->getName())
        ->assertSessionHas(Auth::guard('lms')->getName(), $otherUser->id);

    $this->assertGuest('pkl');
    $this->assertAuthenticatedAs($otherUser, 'lms');
    expect(session()->getId())->not->toBe($oldSessionId);
    expect(session()->token())->not->toBe($oldToken);
    expect(session()->get('unrelated'))->toBe('retained');
    $this->get(route('pkl.dashboard'))->assertUnauthorized();
    $this->get(route('pkl.logout'))->assertMethodNotAllowed();
});

it('allows signing out a stale disabled account', function () {
    $this->actingAs(pklAccount(attributes: ['is_active' => false]), 'pkl')
        ->post(route('pkl.logout'))->assertRedirectToRoute('pkl.login');
    $this->assertGuest('pkl');
});
