<?php

use App\Models\SpmbApplicant;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the public application form', function () {
    $this->get(route('spmb.applications.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/applications/create')
            ->has('religions')
            ->has('programs', 3)
            ->where('auth.user', null)
            ->etc());
});

it('accepts a valid application and assigns a reference number', function () {
    $this->post(route('spmb.applications.store'), [
        'applicant_name' => 'Calon Siswa',
        'gender' => 'P',
        'religion' => 'Islam',
        'address' => 'Jl. Pendidikan No. 1',
        'parent_name' => 'Orang Tua',
        'previous_school' => 'SMP Yadika',
        'phone' => '081234567890',
        'intended_program' => 'Pengembangan Perangkat Lunak Dan Gim',
    ])->assertRedirect();

    $applicant = SpmbApplicant::sole();
    expect($applicant->application_number)->toMatch('/^SPMB-[A-Z0-9]{12}$/')
        ->and($applicant->status)->toBe(SpmbApplicant::STATUS_PENDING);

    $this->get(route('spmb.applications.success', $applicant->application_number))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/applications/success')
            ->where('application.application_number', $applicant->application_number)
            ->missing('application.applicant_name')
            ->etc());
});

it('validates application fields and does not persist invalid data', function () {
    $this->from(route('spmb.applications.create'))
        ->post(route('spmb.applications.store'), [
            'applicant_name' => '',
            'gender' => 'X',
            'religion' => 'Other',
            'phone' => 'call me',
        ])
        ->assertSessionHasErrors(['applicant_name', 'gender', 'religion', 'address', 'parent_name', 'previous_school', 'phone', 'intended_program']);

    expect(SpmbApplicant::count())->toBe(0);
});

it('returns application status without disclosing personal roster data', function () {
    $applicant = SpmbApplicant::factory()->create([
        'application_number' => 'SPMB-ABCDEFGHIJKL',
        'status' => SpmbApplicant::STATUS_ACCEPTED,
    ]);

    $this->get(route('spmb.entry', ['application_number' => $applicant->application_number]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/index')
            ->where('result.application_number', $applicant->application_number)
            ->where('result.status', SpmbApplicant::STATUS_ACCEPTED)
            ->missing('result.applicant_name')
            ->missing('result.phone')
            ->etc());
});

it('shows a not found status for unknown application numbers', function () {
    $this->get(route('spmb.entry', ['application_number' => 'SPMB-ABCDEFGHIJKL']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/index')
            ->where('result', null)
            ->etc());
});
