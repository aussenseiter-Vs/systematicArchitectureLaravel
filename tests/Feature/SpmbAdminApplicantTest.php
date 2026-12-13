<?php

use App\Models\Module;
use App\Models\Role;
use App\Models\SpmbApplicant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function spmbAdmin(): User
{
    $module = Module::where('kode', 'spmb')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'admin')->firstOrFail();
    $user = User::factory()->create();
    $user->roles()->attach($role, ['assigned_at' => now()]);

    return $user;
}

it('requires the spmb administrator role for applicant management and exports', function () {
    $this->get(route('spmb.admin.applicants.index'))->assertUnauthorized();

    $user = User::factory()->create();
    $this->actingAs($user, 'spmb')
        ->get(route('spmb.admin.applicants.index'))
        ->assertForbidden();
});

it('lists applicants with filters and paginated inertia data', function () {
    $user = spmbAdmin();
    SpmbApplicant::factory()->create([
        'applicant_name' => 'Dewi Utami',
        'application_number' => 'SPMB-ABCDEFGHIJKL',
        'status' => SpmbApplicant::STATUS_ACCEPTED,
        'intended_program' => 'Pengembangan Perangkat Lunak Dan Gim',
        'is_paid' => true,
    ]);
    SpmbApplicant::factory()->create([
        'applicant_name' => 'Budi Santoso',
        'application_number' => 'SPMB-MNOPQRSTUVWX',
        'status' => SpmbApplicant::STATUS_PENDING,
        'intended_program' => 'TJKT',
    ]);

    $this->actingAs($user, 'spmb')
        ->get(route('spmb.admin.applicants.index', [
            'search' => 'Dewi',
            'status' => 'accepted',
            'paid' => 'yes',
            'program' => 'Pengembangan Perangkat Lunak Dan Gim',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/admin/applicants/index')
            ->has('applicants.data', 1)
            ->where('applicants.data.0.applicant_name', 'Dewi Utami')
            ->where('filters.search', 'Dewi')
            ->etc());
});

it('creates updates shows and deletes applicants through validated admin actions', function () {
    $user = spmbAdmin();
    $this->actingAs($user, 'spmb');
    $data = [
        'applicant_name' => 'Calon Admin',
        'gender' => 'P',
        'religion' => 'Islam',
        'address' => 'Jl. Sekolah No. 1',
        'parent_name' => 'Orang Tua',
        'previous_school' => 'SMP Negeri',
        'phone' => '081234567890',
        'intended_program' => 'Pengembangan Perangkat Lunak Dan Gim',
    ];

    $this->post(route('spmb.admin.applicants.store'), $data)->assertRedirect();
    $applicant = SpmbApplicant::sole();
    expect($applicant->created_by)->toBe($user->id);

    $this->get(route('spmb.admin.applicants.show', $applicant))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/admin/applicants/show')
            ->where('applicant.application_number', $applicant->application_number)
            ->etc());

    $this->put(route('spmb.admin.applicants.update', $applicant), [
        ...$data,
        'applicant_name' => 'Calon Diperbarui',
    ])->assertRedirect();
    expect($applicant->refresh()->applicant_name)->toBe('Calon Diperbarui');

    $this->delete(route('spmb.admin.applicants.destroy', $applicant))->assertRedirect();
    expect(SpmbApplicant::count())->toBe(0);
});

it('records payment activity locks paid amounts and automatically accepts at the threshold', function () {
    $user = spmbAdmin();
    $applicant = SpmbApplicant::factory()->create(['payment_amount' => 0]);
    $this->actingAs($user, 'spmb');

    $this->patch(route('spmb.admin.applicants.payment', $applicant), [
        'payment_amount' => 2_000_000,
    ])->assertSessionHas('status');

    $applicant->refresh();
    expect($applicant->status)->toBe(SpmbApplicant::STATUS_ACCEPTED)
        ->and($applicant->processed_by)->toBe($user->id)
        ->and($applicant->processed_at)->not->toBeNull();

    $this->patch(route('spmb.admin.applicants.paid', $applicant))->assertSessionHas('status');
    $applicant->refresh();
    expect($applicant->is_paid)->toBeTrue()
        ->and($applicant->paid_by)->toBe($user->id)
        ->and($applicant->paid_at)->not->toBeNull();

    $this->patch(route('spmb.admin.applicants.payment', $applicant), [
        'payment_amount' => 100,
    ])->assertSessionHas('error');
    expect((float) $applicant->refresh()->payment_amount)->toBe(2_000_000.0);

    $this->patch(route('spmb.admin.applicants.unpaid', $applicant))->assertSessionHas('status');
    expect($applicant->refresh()->is_paid)->toBeFalse();
});

it('validates payment, status decisions and admin notes', function () {
    $user = spmbAdmin();
    $applicant = SpmbApplicant::factory()->create();
    $this->actingAs($user, 'spmb')
        ->from(route('spmb.admin.applicants.show', $applicant))
        ->patch(route('spmb.admin.applicants.payment', $applicant), ['payment_amount' => -1])
        ->assertSessionHasErrors('payment_amount');

    $this->from(route('spmb.admin.applicants.show', $applicant))
        ->patch(route('spmb.admin.applicants.status', $applicant), [
            'status' => 'unknown',
            'admin_notes' => str_repeat('a', 5001),
        ])
        ->assertSessionHasErrors(['status', 'admin_notes']);
});

it('exports an xlsx file and provides a summary page for pdf printing', function () {
    $user = spmbAdmin();
    SpmbApplicant::factory()->create([
        'applicant_name' => 'Export Test',
        'intended_program' => 'PPLG',
        'status' => SpmbApplicant::STATUS_ACCEPTED,
    ]);

    $this->actingAs($user, 'spmb')
        ->get(route('spmb.admin.applicants.export.excel'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload();

    $this->get(route('spmb.admin.applicants.export.pdf'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/admin/applicants/summary')
            ->where('totalApplicants', 1)
            ->where('totalAccepted', 1)
            ->where('summary.0.program', 'PPLG')
            ->etc());
});
