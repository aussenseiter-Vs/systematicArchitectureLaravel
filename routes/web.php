<?php

use App\Http\Controllers\Admin\AttendanceMonitoringController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GradePromotionController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Lms\StudentAttendanceController;
use App\Http\Controllers\Lms\TeacherAttendanceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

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

Route::middleware('module.access:lms,guru')
    ->prefix('lms/teacher')
    ->name('lms.teacher.')
    ->group(function (): void {
        Route::get('/assignments/{teachingAssignment}/attendance', [TeacherAttendanceController::class, 'index'])
            ->name('attendance.index');
        Route::post('/assignments/{teachingAssignment}/attendance/open', [TeacherAttendanceController::class, 'open'])
            ->name('attendance.open');
        Route::post('/assignments/{teachingAssignment}/attendance/close', [TeacherAttendanceController::class, 'close'])
            ->name('attendance.close');
        Route::post('/assignments/{teachingAssignment}/attendance/manual', [TeacherAttendanceController::class, 'saveManual'])
            ->name('attendance.manual');
        Route::get('/assignments/{teachingAssignment}/attendance/qr', [TeacherAttendanceController::class, 'qr'])
            ->name('attendance.qr');
    });

Route::middleware('module.access:lms,siswa')
    ->prefix('lms/student/attendance')
    ->name('lms.student.attendance.')
    ->group(function (): void {
        Route::get('/camera', [StudentAttendanceController::class, 'camera'])->name('camera');
        Route::post('/scan/{token}', [StudentAttendanceController::class, 'scan'])->name('scan');
        Route::get('/result', [StudentAttendanceController::class, 'result'])->name('result');
        Route::get('/history', [StudentAttendanceController::class, 'history'])->name('history');
    });

Route::middleware('super-admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/attendance', [AttendanceMonitoringController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/recap', [AttendanceMonitoringController::class, 'recap'])->name('attendance.recap');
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
