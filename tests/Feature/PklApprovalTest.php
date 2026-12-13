<?php

use App\Models\HomeroomAssignment;
use App\Models\Module;
use App\Models\PklPlacement;
use App\Models\PklWorkplace;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;

function pklApprover(string $roleName): User
{
    $user = User::factory()->create();
    $role = Role::query()
        ->whereBelongsTo(Module::query()->where('kode', 'pkl')->firstOrFail())
        ->where('kode', $roleName)
        ->firstOrFail();
    $user->roles()->attach($role);

    return $user;
}

function pendingPklPlacement(): PklPlacement
{
    return PklPlacement::query()->create([
        'student_id' => Student::factory()->create(['class_name' => 'XII RPL 1'])->id,
        'pkl_workplace_id' => PklWorkplace::factory()->create()->id,
        'starts_at' => now()->addWeek()->toDateString(),
        'ends_at' => now()->addMonths(3)->toDateString(),
        'academic_year' => '2026/2027',
        'status' => PklPlacement::STATUS_SUBMITTED,
    ]);
}

function assignHomeroom(User $teacher, string $className = 'XII RPL 1'): void
{
    HomeroomAssignment::query()->create([
        'teacher_id' => $teacher->id,
        'class_name' => $className,
        'academic_year' => '2026/2027',
        'semester' => now()->month >= 7 ? 'Ganjil' : 'Genap',
    ]);
}

function assignGuidanceTeacher(User $teacher, string $className = 'XII RPL 1'): void
{
    TeachingAssignment::query()->create([
        'teacher_id' => $teacher->id,
        'subject_name' => 'BK',
        'class_name' => $className,
        'academic_year' => '2026/2027',
        'semester' => now()->month >= 7 ? 'Ganjil' : 'Genap',
    ]);
}

it('enforces the approval chain, records approvers and exposes progress', function () {
    $placement = pendingPklPlacement();
    $wali = pklApprover('wali_kelas');
    assignHomeroom($wali);
    $guruBk = pklApprover('guru_bk');
    assignGuidanceTeacher($guruBk);
    $kesiswaan = pklApprover('kesiswaan');
    $kepalaJurusan = pklApprover('kepala_jurusan');

    $this->actingAs($guruBk, 'pkl')
        ->post(route('pkl.approval.approve', $placement), ['notes' => 'Siap'])
        ->assertSessionHasErrors('placement');
    $this->actingAs($wali, 'pkl')
        ->get(route('pkl.approval.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('pkl/approval/index')
            ->has('placements.data', 1)
            ->where('placements.data.0.active_stage', 'wali_kelas'));

    $this->actingAs($wali, 'pkl')
        ->post(route('pkl.approval.approve', $placement), ['notes' => 'Disetujui wali'])
        ->assertRedirect(route('pkl.approval.index'));
    $this->assertDatabaseHas('pkl_placements', [
        'id' => $placement->id,
        'approval_wali_kelas_status' => 'approved',
        'approval_wali_kelas_by' => $wali->id,
        'approval_wali_kelas_notes' => 'Disetujui wali',
    ]);

    $this->actingAs($guruBk, 'pkl')
        ->post(route('pkl.approval.approve', $placement), ['notes' => ''])
        ->assertRedirect(route('pkl.approval.index'));
    $this->actingAs($kesiswaan, 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertRedirect(route('pkl.approval.index'));
    $this->assertDatabaseHas('pkl_placements', [
        'id' => $placement->id,
        'status' => PklPlacement::STATUS_SUBMITTED,
        'approval_kesiswaan_by' => $kesiswaan->id,
    ]);

    $this->actingAs($kepalaJurusan, 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertRedirect(route('pkl.approval.index'));

    $placement->refresh();
    expect($placement->isApproved())->toBeTrue()
        ->and($placement->approvalProgress())->toHaveCount(4)
        ->and($placement->approvalProgress()[0]['approver'])->toBe($wali->name);
});

it('limits homeroom and guidance approvals to their assigned classes', function () {
    $placement = pendingPklPlacement();
    $wrongWali = pklApprover('wali_kelas');
    assignHomeroom($wrongWali, 'XI RPL 1');

    $this->actingAs($wrongWali, 'pkl')
        ->get(route('pkl.approval.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('placements.data', 0));
    $this->actingAs($wrongWali, 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertSessionHasErrors('placement');

    $wali = pklApprover('wali_kelas');
    assignHomeroom($wali);
    $this->actingAs($wali, 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertRedirect(route('pkl.approval.index'));

    $wrongBk = pklApprover('guru_bk');
    assignGuidanceTeacher($wrongBk, 'XI RPL 1');
    $this->actingAs($wrongBk, 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertSessionHasErrors('placement');
});

it('requires a rejection reason and ends the approval chain when rejected', function () {
    $placement = pendingPklPlacement();
    $wali = pklApprover('wali_kelas');
    assignHomeroom($wali);

    $this->actingAs($wali, 'pkl')
        ->post(route('pkl.approval.reject', $placement), ['notes' => ''])
        ->assertSessionHasErrors('notes');
    $this->actingAs($wali, 'pkl')
        ->post(route('pkl.approval.reject', $placement), ['notes' => 'Jadwal tidak sesuai'])
        ->assertRedirect(route('pkl.approval.index'));

    $this->assertDatabaseHas('pkl_placements', [
        'id' => $placement->id,
        'status' => PklPlacement::STATUS_REJECTED,
        'approval_wali_kelas_status' => 'rejected',
        'approval_wali_kelas_notes' => 'Jadwal tidak sesuai',
        'approval_wali_kelas_by' => $wali->id,
    ]);
});

it('does not allow an unrelated PKL role or a guest to decide an approval', function () {
    $placement = pendingPklPlacement();

    $this->post(route('pkl.approval.approve', $placement), [])
        ->assertUnauthorized();
    $this->actingAs(pklApprover('admin'), 'pkl')
        ->post(route('pkl.approval.approve', $placement), [])
        ->assertSessionHasErrors('placement');
});
