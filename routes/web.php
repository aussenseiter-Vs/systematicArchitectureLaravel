<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GradePromotionController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Lms\ClassSubjectController;
use App\Http\Controllers\Lms\DashboardController as LmsDashboardController;
use App\Http\Controllers\Lms\LearningMaterialController;
use App\Http\Controllers\Lms\LearningTaskController;
use App\Http\Controllers\Lms\LoginController as LmsLoginController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('module.access:lms,guru')->group(function (): void {
    Route::get('/lms/guru/kelas/{assignment}/tugas', [LearningTaskController::class, 'teacherIndex'])->name('lms.guru.tugas.index');
    Route::post('/lms/guru/kelas/{assignment}/tugas', [LearningTaskController::class, 'store'])->name('lms.guru.tugas.store');
    Route::get('/lms/guru/tugas/{task}', [LearningTaskController::class, 'teacherShow'])->name('lms.guru.tugas.show');
    Route::put('/lms/guru/tugas/{task}', [LearningTaskController::class, 'update'])->name('lms.guru.tugas.update');
    Route::delete('/lms/guru/tugas/{task}', [LearningTaskController::class, 'destroy'])->name('lms.guru.tugas.destroy');
    Route::put('/lms/guru/submissions/{submission}/grade', [LearningTaskController::class, 'grade'])->name('lms.guru.tugas.grade');
});
Route::middleware('module.access:lms,siswa')->group(function (): void {
    Route::get('/lms/siswa/kelas/{assignment}/tugas', [LearningTaskController::class, 'studentIndex'])->name('lms.siswa.tugas.index');
    Route::get('/lms/siswa/tugas/{task}', [LearningTaskController::class, 'studentShow'])->name('lms.siswa.tugas.show');
    Route::post('/lms/siswa/tugas/{task}/groups', [LearningTaskController::class, 'createGroup'])->name('lms.siswa.tugas.groups');
    Route::post('/lms/siswa/tugas/{task}/submit', [LearningTaskController::class, 'submit'])->name('lms.siswa.tugas.submit');
});
Route::middleware('module.access:lms,guru,siswa')->group(function (): void {
    Route::get('/lms/tasks/{task}/file', [LearningTaskController::class, 'taskFile'])->name('lms.tasks.file');
    Route::get('/lms/submissions/{submission}/file', [LearningTaskController::class, 'submissionFile'])->name('lms.submissions.file');
});
Route::get('/lms/guru/kelas', [ClassSubjectController::class, 'teacher'])
    ->middleware('module.access:lms,guru')->name('lms.guru.kelas.index');
Route::get('/lms/siswa/kelas', [ClassSubjectController::class, 'student'])
    ->middleware('module.access:lms,siswa')->name('lms.siswa.kelas.index');
Route::middleware('module.access:lms,guru')->group(function (): void {
    Route::get('/lms/guru/kelas/{assignment}/materi', [LearningMaterialController::class, 'teacher'])->name('lms.guru.materi.index');
    Route::post('/lms/guru/kelas/{assignment}/materi', [LearningMaterialController::class, 'store'])->name('lms.guru.materi.store');
    Route::put('/lms/guru/materi/{material}', [LearningMaterialController::class, 'update'])->name('lms.guru.materi.update');
    Route::delete('/lms/guru/materi/{material}', [LearningMaterialController::class, 'destroy'])->name('lms.guru.materi.destroy');
});
Route::middleware('module.access:lms,siswa')->group(function (): void {
    Route::get('/lms/siswa/kelas/{assignment}/materi', [LearningMaterialController::class, 'student'])->name('lms.siswa.materi.index');
    Route::post('/lms/siswa/materi/{material}/complete', [LearningMaterialController::class, 'complete'])->name('lms.siswa.materi.complete');
});
Route::get('/lms/materials/{material}/file', [LearningMaterialController::class, 'download'])
    ->middleware('module.access:lms,guru,siswa')->name('lms.materials.file');

Route::inertia('/pkl', 'modules/entry', [
    'module' => [
        'code' => 'pkl',
        'name' => 'Praktik Kerja Lapangan',
        'description' => 'Portal penempatan dan pendampingan praktik kerja lapangan.',
    ],
])->name('pkl.entry');

Route::inertia('/spmb', 'modules/entry', [
    'module' => [
        'code' => 'spmb',
        'name' => 'Sistem Penerimaan Murid Baru',
        'description' => 'Informasi dan layanan penerimaan murid baru.',
    ],
])->name('spmb.entry');

Route::inertia('/lms', 'modules/entry', [
    'module' => [
        'code' => 'lms',
        'name' => 'Learning Management System',
        'description' => 'Portal pembelajaran untuk guru dan siswa.',
    ],
])->name('lms.entry');
Route::get('/lms/login', [LmsLoginController::class, 'create'])->name('lms.login');
Route::post('/lms/login', [LmsLoginController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('lms.login.store');
Route::middleware('module.access:lms')
    ->prefix('lms')
    ->name('lms.')
    ->group(function (): void {
        Route::get('/dashboard', LmsDashboardController::class)->name('dashboard');
        Route::post('/logout', [LmsLoginController::class, 'destroy'])->name('logout');
    });

foreach (['pkl', 'spmb', 'lms'] as $module) {
    Route::prefix($module)
        ->name($module.'.')
        ->middleware('module.access:'.$module)
        ->group(function () use ($module): void {
            Route::get('/profile', [ProfileController::class, 'edit'])
                ->defaults('module', $module)
                ->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])
                ->defaults('module', $module)
                ->name('profile.update');
            Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
                ->defaults('module', $module)
                ->name('profile.password');
            Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
                ->defaults('module', $module)
                ->name('profile.avatar');
            Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])
                ->defaults('module', $module)
                ->name('profile.avatar.delete');
        });
}

Route::middleware('super-admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/grade-promotions', [GradePromotionController::class, 'index'])->name('grade-promotions.index');
        Route::get('/grade-promotions/template', [GradePromotionController::class, 'template'])->name('grade-promotions.template');
        Route::post('/grade-promotions/preview', [GradePromotionController::class, 'preview'])->name('grade-promotions.preview');
        Route::post('/grade-promotions/execute', [GradePromotionController::class, 'execute'])->name('grade-promotions.execute');
        Route::get('/bell-schedule', [ScheduleController::class, 'bellSchedule'])->name('bell-schedule.edit');
        Route::put('/bell-schedule', [ScheduleController::class, 'updateBellSchedule'])->name('bell-schedule.update');
        Route::get('/schedules/import', [ScheduleController::class, 'importPage'])->name('schedules.import');
        Route::get('/schedules/import/template', [ScheduleController::class, 'template'])->name('schedules.import.template');
        Route::get('/schedules/export', [ScheduleController::class, 'export'])->name('schedules.export');
        Route::post('/schedules/import', [ScheduleController::class, 'import'])->name('schedules.import.process');
        Route::get('/schedules/import/results', [ScheduleController::class, 'importResults'])->name('schedules.import-results');
        Route::resource('schedules', ScheduleController::class)->except(['show']);
        Route::get('/students/template', [StudentController::class, 'template'])->name('students.template');
        Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');
        Route::post('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');
        Route::resource('students', StudentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/users', [UserAccessController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserAccessController::class, 'create'])->name('users.create');
        Route::post('/users', [UserAccessController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/access', [UserAccessController::class, 'edit'])->name('users.access');
        Route::put('/users/{user}/access', [UserAccessController::class, 'update'])->name('users.access.update');
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        Route::post('/teachers/{teacher}/assignments', [TeacherController::class, 'assign'])->name('teachers.assign');
        Route::post('/teachers/{teacher}/homeroom', [TeacherController::class, 'assignHomeroom'])->name('teachers.homeroom');
        Route::delete('/teaching-assignments/{assignment}', [TeacherController::class, 'removeAssignment'])->name('teaching-assignments.destroy');
        Route::delete('/homeroom-assignments/{assignment}', [TeacherController::class, 'removeHomeroom'])->name('homeroom-assignments.destroy');
    });
