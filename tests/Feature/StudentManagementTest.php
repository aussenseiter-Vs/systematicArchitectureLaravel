<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function studentAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('renders students for a super admin', function () {
    $student = Student::factory()->create();

    $response = $this->actingAs(studentAdmin())->get('/admin/students');

    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/students/index')
        ->where('students.data.0.nis', $student->nis));
});

it('creates a student and assigns the student role', function () {
    $response = $this->actingAs(studentAdmin())->post('/admin/students', [
        'nis' => '20260001',
        'name' => 'Siswa Baru',
        'email' => 'siswa@example.test',
        'class_name' => 'X RPL 1',
    ]);

    $response->assertRedirect('/admin/students');
    $student = Student::query()->where('nis', '20260001')->firstOrFail();
    expect($student->user)->not->toBeNull();
    $this->assertDatabaseHas('users', ['email' => 'siswa@example.test']);
    expect($student->user->hasModuleRole('lms', 'siswa'))->toBeTrue();
});

it('imports students from the CSV template', function () {
    $file = UploadedFile::fake()->createWithContent('students.csv', "nis,name,email,class_name,is_active\n20260002,Siswa Impor,impor@example.test,XI RPL 1,1\n");

    $response = $this->actingAs(studentAdmin())->post('/admin/students/import', ['file' => $file]);

    $response->assertRedirect('/admin/students');
    $this->assertDatabaseHas('students', ['nis' => '20260002', 'name' => 'Siswa Impor']);
});

it('forbids regular users from managing students', function () {
    $response = $this->actingAs(User::factory()->create())->get('/admin/students');

    $response->assertForbidden();
});
