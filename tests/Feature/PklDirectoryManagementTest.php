<?php

use App\Models\Module;
use App\Models\PklMemorandum;
use App\Models\PklPartner;
use App\Models\PklSupervisor;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function pklAdministrator(): User
{
    $user = User::factory()->create();
    $role = Role::query()
        ->whereBelongsTo(Module::query()->where('kode', 'pkl')->firstOrFail())
        ->where('kode', 'admin')
        ->firstOrFail();
    $user->roles()->attach($role);

    return $user;
}

it('allows only PKL administrators to manage the roster', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'pkl')
        ->get(route('pkl.admin.students.index'))
        ->assertForbidden();

    $response = $this->actingAs(pklAdministrator(), 'pkl')
        ->get(route('pkl.admin.students.index'));

    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('pkl/admin/students/index')
        ->has('students.data', 0));
});

it('creates, filters, updates and deletes PKL student profiles', function () {
    $administrator = pklAdministrator();
    $student = Student::factory()->create([
        'nis' => 'PKL-12345',
        'name' => 'Ayu Pratama',
        'class_name' => 'XII RPL 1',
        'gender' => 'P',
        'phone' => '08123456789',
        'address' => 'Jalan Sekolah',
    ]);
    Student::factory()->create([
        'name' => 'Budi Santoso',
        'class_name' => 'XI RPL 1',
    ]);

    $this->actingAs($administrator, 'pkl')
        ->get(route('pkl.admin.students.index', ['search' => 'Ayu', 'class_name' => 'XII RPL 1']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.nis', 'PKL-12345')
            ->where('students.data.0.gender', 'P'));

    $this->actingAs($administrator, 'pkl')->put(route('pkl.admin.students.update', $student), [
        'nis' => 'PKL-12345',
        'name' => 'Ayu Baru',
        'email' => null,
        'class_name' => 'XII RPL 2',
        'gender' => 'P',
        'phone' => null,
        'address' => null,
        'is_active' => false,
    ])->assertRedirect(route('pkl.admin.students.index'));

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Ayu Baru',
        'class_name' => 'XII RPL 2',
        'is_active' => false,
    ]);

    $this->actingAs($administrator, 'pkl')
        ->delete(route('pkl.admin.students.destroy', $student))
        ->assertRedirect(route('pkl.admin.students.index'));

    $this->assertDatabaseMissing('students', ['id' => $student->id]);
});

it('validates unique student and supervisor identifiers', function () {
    $administrator = pklAdministrator();
    Student::factory()->create(['nis' => 'PKL-111']);
    PklSupervisor::factory()->create(['employee_number' => 'NIP-111']);

    $this->actingAs($administrator, 'pkl')
        ->post(route('pkl.admin.students.store'), [
            'nis' => 'PKL-111',
            'name' => 'Siswa Duplikat',
            'class_name' => 'XII RPL 1',
            'gender' => 'L',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('nis');

    $this->actingAs($administrator, 'pkl')
        ->post(route('pkl.admin.supervisors.store'), [
            'employee_number' => 'NIP-111',
            'name' => 'Pembimbing Duplikat',
        ])
        ->assertSessionHasErrors('employee_number');
});

it('manages supervisor records with search and update', function () {
    $administrator = pklAdministrator();

    $this->actingAs($administrator, 'pkl')->post(route('pkl.admin.supervisors.store'), [
        'employee_number' => 'NIP-2026',
        'name' => 'Dewi Pembimbing',
        'phone' => '08123456789',
        'email' => 'dewi@example.test',
    ])->assertRedirect(route('pkl.admin.supervisors.index'));

    $supervisor = PklSupervisor::query()->firstOrFail();

    $this->actingAs($administrator, 'pkl')
        ->get(route('pkl.admin.supervisors.index', ['search' => 'NIP-2026']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('supervisors.data', 1)
            ->where('supervisors.data.0.name', 'Dewi Pembimbing'));

    $this->actingAs($administrator, 'pkl')->put(route('pkl.admin.supervisors.update', $supervisor), [
        'employee_number' => 'NIP-2026',
        'name' => 'Dewi Baru',
        'phone' => null,
        'email' => null,
    ])->assertRedirect(route('pkl.admin.supervisors.index'));

    $this->assertDatabaseHas('pkl_supervisors', ['id' => $supervisor->id, 'name' => 'Dewi Baru']);
});

it('stores and privately downloads workplace memorandum files', function () {
    Storage::fake('local');
    $administrator = pklAdministrator();
    $workplace = PklPartner::factory()->create(['name' => 'Mitra Baru']);

    $this->actingAs($administrator, 'pkl')
        ->post(route('pkl.admin.workplaces.memorandums.store', $workplace), [
            'title' => 'MoU Sekolah',
            'agreement_number' => 'MOU-2026-01',
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-01-01',
            'description' => 'Kerja sama praktik',
            'is_public' => true,
            'file' => UploadedFile::fake()->create('kerja-sama.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect(route('pkl.admin.workplaces.show', $workplace));

    $memorandum = PklMemorandum::query()->firstOrFail();
    Storage::disk('local')->assertExists($memorandum->file_path);
    $this->assertDatabaseHas('pkl_memoranda', [
        'id' => $memorandum->id,
        'pkl_partner_id' => $workplace->id,
        'is_public' => true,
    ]);

    $this->actingAs($administrator, 'pkl')
        ->get(route('pkl.admin.memorandums.download', $memorandum))
        ->assertOk()
        ->assertHeader('content-disposition');

    $this->actingAs(User::factory()->create(), 'pkl')
        ->get(route('pkl.admin.memorandums.download', $memorandum))
        ->assertForbidden();
});

it('removes memorandum files when a workplace is deleted', function () {
    Storage::fake('local');
    $administrator = pklAdministrator();
    $workplace = PklPartner::factory()->create();
    $memorandum = PklMemorandum::factory()->create([
        'pkl_partner_id' => $workplace->id,
        'file_path' => 'mou-pkl/example.pdf',
    ]);
    Storage::disk('local')->put($memorandum->file_path, 'private file');

    $this->actingAs($administrator, 'pkl')
        ->delete(route('pkl.admin.workplaces.destroy', $workplace))
        ->assertRedirect(route('pkl.admin.workplaces.index'));

    Storage::disk('local')->assertMissing($memorandum->file_path);
    $this->assertDatabaseMissing('pkl_memoranda', ['id' => $memorandum->id]);
});
