<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function gradePromotionAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('shows available source classes and empty history to a super admin', function () {
    $student = Student::factory()->create(['class_name' => 'X RPL 1']);

    $response = $this->actingAs(gradePromotionAdmin())->get('/admin/grade-promotions');

    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/grade-promotions/index')
        ->where('classes.0', 'X RPL 1')
        ->has('promotions', 0));
});

it('downloads a template for the selected source class', function () {
    Student::factory()->create([
        'nis' => '20261005',
        'name' => 'Murid Template',
        'class_name' => 'X RPL 1',
    ]);

    $this->actingAs(gradePromotionAdmin())
        ->get('/admin/grade-promotions/template?source_class=X%20RPL%201')
        ->assertDownload('template-kenaikan-kelas.csv');
});

it('previews promotion rows without changing student records', function () {
    $student = Student::factory()->create([
        'nis' => '20261001',
        'name' => 'Murid Preview',
        'class_name' => 'X RPL 1',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'promosi.csv',
        "nis,current_class,new_class,status\n20261001,X RPL 1,XI RPL 1,aktif\n",
    );

    $response = $this->actingAs(gradePromotionAdmin())->post('/admin/grade-promotions/preview', ['file' => $file]);

    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/grade-promotions/preview')
        ->where('rows.0.nis', $student->nis)
        ->where('rows.0.new_class', 'XI RPL 1')
        ->where('counts.promoted', 1));
    $this->assertDatabaseHas('students', ['id' => $student->id, 'class_name' => 'X RPL 1']);
    $this->assertDatabaseCount('grade_promotions', 0);
});

it('executes the preview atomically and writes an audit record', function () {
    $admin = gradePromotionAdmin();
    $student = Student::factory()->create([
        'nis' => '20261002',
        'class_name' => 'XI RPL 1',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'promosi.csv',
        "nis,current_class,new_class,status\n20261002,XI RPL 1,XII RPL 1,aktif\n",
    );

    $this->actingAs($admin)->post('/admin/grade-promotions/preview', ['file' => $file])->assertOk();
    $previewKey = session('grade_promotion_preview.key');

    $response = $this->post('/admin/grade-promotions/execute', ['preview_key' => $previewKey]);

    $response->assertRedirect('/admin/grade-promotions');
    $this->assertDatabaseHas('students', ['id' => $student->id, 'class_name' => 'XII RPL 1']);
    $this->assertDatabaseHas('grade_promotions', [
        'executed_by' => $admin->id,
        'source_class' => 'XI RPL 1',
        'affected_students' => 1,
    ]);
    expect(session()->has('grade_promotion_preview'))->toBeFalse();
});

it('marks graduating students inactive and skips mismatched students in preview', function () {
    $student = Student::factory()->create([
        'nis' => '20261003',
        'class_name' => 'XII RPL 1',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'promosi.csv',
        "nis,current_class,new_class,status\n20261003,XII RPL 1,,lulus\n99999999,XII RPL 1,,lulus\n",
    );

    $this->actingAs(gradePromotionAdmin())->post('/admin/grade-promotions/preview', ['file' => $file])->assertOk();
    $previewKey = session('grade_promotion_preview.key');
    $this->post('/admin/grade-promotions/execute', ['preview_key' => $previewKey])->assertRedirect('/admin/grade-promotions');

    $this->assertDatabaseHas('students', ['id' => $student->id, 'is_active' => false]);
    $this->assertDatabaseHas('grade_promotions', ['graduated_students' => 1, 'skipped_students' => 1]);
});

it('rejects a stale preview without partially changing students', function () {
    $student = Student::factory()->create([
        'nis' => '20261004',
        'class_name' => 'X RPL 1',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'promosi.csv',
        "nis,current_class,new_class,status\n20261004,X RPL 1,XI RPL 1,aktif\n",
    );

    $this->actingAs(gradePromotionAdmin())->post('/admin/grade-promotions/preview', ['file' => $file])->assertOk();
    $previewKey = session('grade_promotion_preview.key');
    $student->update(['class_name' => 'X TKJ 1']);

    $this->post('/admin/grade-promotions/execute', ['preview_key' => $previewKey])->assertConflict();

    $this->assertDatabaseHas('students', ['id' => $student->id, 'class_name' => 'X TKJ 1']);
    $this->assertDatabaseCount('grade_promotions', 0);
});

it('prevents another super admin from executing a preview', function () {
    $file = UploadedFile::fake()->createWithContent(
        'promosi.csv',
        "nis,current_class,new_class,status\n20261006,X RPL 1,XI RPL 1,aktif\n",
    );
    Student::factory()->create(['nis' => '20261006', 'class_name' => 'X RPL 1']);

    $this->actingAs(gradePromotionAdmin())
        ->post('/admin/grade-promotions/preview', ['file' => $file])
        ->assertOk();
    $previewKey = session('grade_promotion_preview.key');
    $this->actingAs(gradePromotionAdmin());

    $this->post('/admin/grade-promotions/execute', ['preview_key' => $previewKey])->assertConflict();
    $this->assertDatabaseHas('students', ['nis' => '20261006', 'class_name' => 'X RPL 1']);
});

it('forbids regular users from managing grade promotions', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/grade-promotions')
        ->assertForbidden();
});

it('validates the preview upload', function () {
    $this->actingAs(gradePromotionAdmin())
        ->from('/admin/grade-promotions')
        ->post('/admin/grade-promotions/preview')
        ->assertSessionHasErrors('file');
});
