<?php

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function academicAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('restricts academic structure management to super admins', function () {
    $this->get(route('admin.jurusans.index'))->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.kelas.index'))
        ->assertForbidden();
});

it('creates jurusans, classes, and subjects with validated references', function () {
    $this->actingAs(academicAdmin());
    $department = Jurusan::create(['kode' => 'PPLG', 'nama' => 'Pengembangan Perangkat Lunak']);

    $this->post(route('admin.kelas.store'), [
        'nama_kelas' => 'XI PPLG 1', 'tingkat' => 'XI', 'jurusan_id' => $department->id,
    ])->assertSessionHasNoErrors();
    $this->post(route('admin.mata-pelajaran.store'), [
        'kode' => 'MTK', 'nama' => 'Matematika', 'jurusan_id' => $department->id,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('kelas', ['nama_kelas' => 'XI PPLG 1', 'jurusan_id' => $department->id]);
    $this->assertDatabaseHas('mata_pelajarans', ['kode' => 'MTK', 'jurusan_id' => $department->id]);
});

it('rejects duplicate codes and invalid class levels', function () {
    $this->actingAs(academicAdmin());
    Jurusan::create(['kode' => 'PPLG', 'nama' => 'Existing']);
    $department = Jurusan::firstOrFail();

    $this->post(route('admin.jurusans.store'), ['kode' => 'PPLG', 'nama' => 'Duplicate'])
        ->assertSessionHasErrors('kode');
    $this->post(route('admin.kelas.store'), [
        'nama_kelas' => 'Bad', 'tingkat' => 'XIII', 'jurusan_id' => $department->id,
    ])->assertSessionHasErrors('tingkat');
});

it('prevents deleting a department that still has classes', function () {
    $this->actingAs(academicAdmin());
    $department = Jurusan::create(['kode' => 'PPLG', 'nama' => 'Existing']);
    Kelas::create(['nama_kelas' => 'X PPLG 1', 'tingkat' => 'X', 'jurusan_id' => $department->id]);

    $this->delete(route('admin.jurusans.destroy', $department))->assertSessionHasErrors('delete');
    $this->assertDatabaseHas('jurusans', ['id' => $department->id]);
});

it('imports subjects from a csv template-compatible upload', function () {
    $this->actingAs(academicAdmin());
    $csv = UploadedFile::fake()->createWithContent('subjects.csv', "kode,nama,jurusan_id\nENG,English,\n");

    $this->post(route('admin.mata-pelajaran.import'), ['file' => $csv])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mata_pelajarans', ['kode' => 'ENG', 'nama' => 'English', 'jurusan_id' => null]);
});
