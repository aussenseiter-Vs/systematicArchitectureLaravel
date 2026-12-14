<?php

use App\Models\LessonPlanModule;
use App\Models\LmsGradeWeight;
use App\Models\LmsStudentGrade;
use App\Models\Module;
use App\Models\Role;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function lmsTeacher(): User
{
    $module = Module::where('kode', 'lms')->firstOrFail();
    $role = Role::whereBelongsTo($module)->where('kode', 'guru')->firstOrFail();
    $teacher = User::factory()->create();
    $teacher->roles()->attach($role, ['assigned_at' => now()]);

    return $teacher;
}

function lmsTeachingAssignment(User $teacher, array $attributes = []): TeachingAssignment
{
    return TeachingAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'class_name' => 'XI PPLG 1',
        'subject_name' => 'Pemrograman Web',
        ...$attributes,
    ]);
}

it('restricts grade screens, updates, and exports to LMS teachers and their own assignments', function () {
    $this->get(route('lms.teacher.grades.index'))->assertUnauthorized();

    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $otherTeacher = lmsTeacher();
    $otherAssignment = lmsTeachingAssignment($otherTeacher);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.teacher.grades.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/grades/index')
            ->has('assignments', 1)
            ->where('assignments.0.id', $assignment->id)
            ->etc());

    $this->get(route('lms.teacher.grades.show', $otherAssignment))->assertForbidden();
    $this->put(route('lms.teacher.grades.weights', $otherAssignment), [
        'task_weight' => 40,
        'midterm_weight' => 20,
        'final_weight' => 20,
        'conduct_weight' => 20,
    ])->assertForbidden();
    $this->get(route('lms.teacher.grades.export', $otherAssignment))->assertForbidden();
});

it('displays assigned students and computes a weighted final score', function () {
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $student = Student::factory()->create([
        'name' => 'Siswa Satu',
        'nis' => '123450',
        'class_name' => $assignment->class_name,
    ]);
    Student::factory()->create(['class_name' => 'XII PPLG 1']);
    LmsGradeWeight::query()->create([
        'teaching_assignment_id' => $assignment->id,
        'task_weight' => 40,
        'midterm_weight' => 20,
        'final_weight' => 20,
        'conduct_weight' => 20,
    ]);
    LmsStudentGrade::query()->create([
        'teaching_assignment_id' => $assignment->id,
        'student_id' => $student->id,
        'midterm_score' => 80,
        'final_score' => 90,
        'conduct_rating' => 'Baik',
        'conduct_notes' => 'Aktif berdiskusi',
    ]);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.teacher.grades.show', $assignment))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('lms/teacher/grades/show')
            ->has('students', 1)
            ->where('students.0.name', 'Siswa Satu')
            ->where('students.0.final_score_weighted', 50)
            ->where('students.0.complete', false)
            ->etc());
});

it('requires weights to total exactly 100 percent', function () {
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $this->actingAs($teacher, 'lms')
        ->from(route('lms.teacher.grades.show', $assignment))
        ->put(route('lms.teacher.grades.weights', $assignment), [
            'task_weight' => 40,
            'midterm_weight' => 20,
            'final_weight' => 20,
            'conduct_weight' => 10,
        ])
        ->assertSessionHasErrors('task_weight');
    expect(LmsGradeWeight::count())->toBe(0);

    $this->put(route('lms.teacher.grades.weights', $assignment), [
        'task_weight' => 40,
        'midterm_weight' => 20,
        'final_weight' => 20,
        'conduct_weight' => 20,
    ])->assertSessionHas('status');
    expect(LmsGradeWeight::sole()->conduct_weight)->toBe(20);
});

it('saves STS, SAS, conduct and audit user for students in the assigned class', function () {
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $student = Student::factory()->create(['class_name' => $assignment->class_name]);

    $this->actingAs($teacher, 'lms')
        ->put(route('lms.teacher.grades.update', $assignment), [
            'grades' => [
                $student->id => [
                    'midterm_score' => 88.5,
                    'final_score' => 91,
                    'conduct_rating' => 'Sangat Baik',
                    'conduct_notes' => 'Konsisten.',
                ],
            ],
        ])
        ->assertSessionHas('status');

    $grade = LmsStudentGrade::sole();
    expect((float) $grade->midterm_score)->toBe(88.5)
        ->and((float) $grade->final_score)->toBe(91.0)
        ->and($grade->conduct_rating)->toBe('Sangat Baik')
        ->and($grade->updated_by)->toBe($teacher->id);

    $outsideStudent = Student::factory()->create(['class_name' => 'XII PPLG 2']);
    $this->put(route('lms.teacher.grades.update', $assignment), [
        'grades' => [
            $outsideStudent->id => [
                'midterm_score' => 10,
                'final_score' => 10,
                'conduct_rating' => 'Kurang',
            ],
        ],
    ])->assertForbidden();

    $this->put(route('lms.teacher.grades.update', $assignment), [
        'grades' => [
            $student->id => [
                'midterm_score' => 101,
                'final_score' => -1,
                'conduct_rating' => 'Invalid',
                'conduct_notes' => str_repeat('x', 256),
            ],
        ],
    ])->assertSessionHasErrors([
        "grades.{$student->id}.midterm_score",
        "grades.{$student->id}.final_score",
        "grades.{$student->id}.conduct_rating",
        "grades.{$student->id}.conduct_notes",
    ]);
});

it('uses graded task submissions for the task average when the task workflow exists', function () {
    Schema::create('learning_tasks', function ($table): void {
        $table->id();
        $table->foreignId('teaching_assignment_id');
    });
    Schema::create('task_submissions', function ($table): void {
        $table->id();
        $table->foreignId('learning_task_id');
        $table->foreignId('student_id');
        $table->foreignId('task_group_id')->nullable();
        $table->decimal('score', 5, 2)->nullable();
        $table->timestamp('graded_at')->nullable();
    });
    Schema::create('task_group_members', function ($table): void {
        $table->id();
        $table->foreignId('learning_task_id');
        $table->foreignId('task_group_id');
        $table->foreignId('student_id');
    });
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $student = Student::factory()->create(['class_name' => $assignment->class_name]);
    $taskOne = (int) DB::table('learning_tasks')->insertGetId([
        'teaching_assignment_id' => $assignment->id,
    ]);
    $taskTwo = (int) DB::table('learning_tasks')->insertGetId([
        'teaching_assignment_id' => $assignment->id,
    ]);
    DB::table('task_submissions')->insert([
        [
            'learning_task_id' => $taskOne,
            'student_id' => $student->id,
            'task_group_id' => null,
            'score' => 80,
            'graded_at' => now(),
        ],
        [
            'learning_task_id' => $taskTwo,
            'student_id' => $student->id,
            'task_group_id' => null,
            'score' => 100,
            'graded_at' => now(),
        ],
    ]);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.teacher.grades.show', $assignment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.0.task_average', 90)
            ->where('students.0.graded_tasks', 2)
            ->etc());
});

it('includes every member of graded group task submissions and excludes reset or other assignment grades', function () {
    Schema::create('learning_tasks', function ($table): void {
        $table->id();
        $table->foreignId('teaching_assignment_id');
    });
    Schema::create('task_submissions', function ($table): void {
        $table->id();
        $table->foreignId('learning_task_id');
        $table->foreignId('student_id');
        $table->foreignId('task_group_id')->nullable();
        $table->decimal('score', 5, 2)->nullable();
        $table->timestamp('graded_at')->nullable();
    });
    Schema::create('task_group_members', function ($table): void {
        $table->id();
        $table->foreignId('learning_task_id');
        $table->foreignId('task_group_id');
        $table->foreignId('student_id');
    });
    Schema::create('task_groups', function ($table): void {
        $table->id();
        $table->foreignId('learning_task_id');
        $table->foreignId('leader_id');
        $table->string('name');
    });

    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    $leader = Student::factory()->create(['class_name' => $assignment->class_name]);
    $member = Student::factory()->create(['class_name' => $assignment->class_name]);
    $tasks = [];

    foreach ([0, 100, null] as $score) {
        $taskId = (int) DB::table('learning_tasks')->insertGetId([
            'teaching_assignment_id' => $assignment->id,
        ]);
        $groupId = $taskId + 100;
        $tasks[] = [$taskId, $groupId, $score];
        DB::table('task_groups')->insert([
            'id' => $groupId,
            'learning_task_id' => $taskId,
            'leader_id' => $leader->id,
            'name' => "Kelompok {$taskId}",
        ]);

        foreach ([$leader, $member] as $student) {
            DB::table('task_group_members')->insert([
                'learning_task_id' => $taskId,
                'task_group_id' => $groupId,
                'student_id' => $student->id,
            ]);
        }
    }

    foreach ($tasks as [$taskId, $groupId, $score]) {
        DB::table('task_submissions')->insert([
            'learning_task_id' => $taskId,
            'student_id' => $leader->id,
            'task_group_id' => $groupId,
            'score' => $score,
            'graded_at' => $score === null ? null : now(),
        ]);
    }

    $otherAssignment = lmsTeachingAssignment($teacher, ['subject_name' => 'Matematika']);
    $otherTaskId = (int) DB::table('learning_tasks')->insertGetId([
        'teaching_assignment_id' => $otherAssignment->id,
    ]);
    DB::table('task_submissions')->insert([
        'learning_task_id' => $otherTaskId,
        'student_id' => $leader->id,
        'task_group_id' => null,
        'score' => 20,
        'graded_at' => now(),
    ]);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.teacher.grades.show', $assignment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.0.task_average', 50)
            ->where('students.0.graded_tasks', 2)
            ->where('students.1.task_average', 50)
            ->where('students.1.graded_tasks', 2)
            ->etc());
});

it('stores lesson-plan files privately and only allows the teaching owner to download or delete them', function () {
    Storage::fake('local');
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);

    $this->actingAs($teacher, 'lms')
        ->post(route('lms.teacher.lesson-plans.store', $assignment), [
            'title' => 'RPP API',
            'description' => 'Materi privat guru.',
            'file' => UploadedFile::fake()->create('rpp.pdf', 32, 'application/pdf'),
        ])
        ->assertSessionHas('status');

    $module = LessonPlanModule::sole();
    Storage::disk('local')->assertExists($module->file_path);
    $this->get(route('lms.teacher.lesson-plans.download', $module))->assertOk();

    $otherTeacher = User::factory()->create();
    $otherAssignment = lmsTeachingAssignment($otherTeacher);
    $this->actingAs($otherTeacher, 'lms')
        ->get(route('lms.teacher.lesson-plans.download', $module))
        ->assertForbidden();

    $this->delete(route('lms.teacher.lesson-plans.destroy', $module))->assertForbidden();
    $this->actingAs($teacher, 'lms')
        ->delete(route('lms.teacher.lesson-plans.destroy', $module))
        ->assertSessionHas('status');
    Storage::disk('local')->assertMissing($module->file_path);

    expect($otherAssignment->exists)->toBeTrue();
});

it('exports the class grade roster as an Excel workbook', function () {
    $teacher = lmsTeacher();
    $assignment = lmsTeachingAssignment($teacher);
    Student::factory()->create(['class_name' => $assignment->class_name]);

    $this->actingAs($teacher, 'lms')
        ->get(route('lms.teacher.grades.export', $assignment))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload();
});
