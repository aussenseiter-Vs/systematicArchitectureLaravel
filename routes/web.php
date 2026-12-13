<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GradePromotionController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Pkl\ApprovalController as PklApprovalController;
use App\Http\Controllers\Pkl\PlacementController as PklPlacementController;
use App\Http\Controllers\Pkl\StudentController as PklStudentController;
use App\Http\Controllers\Pkl\SupervisorController as PklSupervisorController;
use App\Http\Controllers\Pkl\WorkplaceController as PklWorkplaceController;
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

Route::prefix('pkl')
    ->name('pkl.')
    ->middleware('module.access:pkl')
    ->group(function (): void {
        Route::get('/applications', [PklPlacementController::class, 'application'])->name('applications.index');
        Route::post('/applications', [PklPlacementController::class, 'submitApplication'])->name('applications.store');
        Route::get('/approval', [PklApprovalController::class, 'index'])->name('approval.index');
        Route::post('/approval/{placement}/approve', [PklApprovalController::class, 'approve'])->name('approval.approve');
        Route::post('/approval/{placement}/reject', [PklApprovalController::class, 'reject'])->name('approval.reject');
    });

Route::prefix('pkl/admin')
    ->name('pkl.admin.')
    ->middleware('module.access:pkl,admin')
    ->group(function (): void {
        Route::get('/students', [PklStudentController::class, 'index'])->name('students.index');
        Route::post('/students', [PklStudentController::class, 'store'])->name('students.store');
        Route::put('/students/{student}', [PklStudentController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [PklStudentController::class, 'destroy'])->name('students.destroy');

        Route::get('/supervisors', [PklSupervisorController::class, 'index'])->name('supervisors.index');
        Route::post('/supervisors', [PklSupervisorController::class, 'store'])->name('supervisors.store');
        Route::put('/supervisors/{supervisor}', [PklSupervisorController::class, 'update'])->name('supervisors.update');
        Route::delete('/supervisors/{supervisor}', [PklSupervisorController::class, 'destroy'])->name('supervisors.destroy');

        Route::get('/workplaces', [PklWorkplaceController::class, 'index'])->name('workplaces.index');
        Route::post('/workplaces', [PklWorkplaceController::class, 'store'])->name('workplaces.store');
        Route::get('/workplaces/{workplace}', [PklWorkplaceController::class, 'show'])->name('workplaces.show');
        Route::put('/workplaces/{workplace}', [PklWorkplaceController::class, 'update'])->name('workplaces.update');
        Route::delete('/workplaces/{workplace}', [PklWorkplaceController::class, 'destroy'])->name('workplaces.destroy');
        Route::get('/placements', [PklPlacementController::class, 'adminIndex'])->name('placements.index');
        Route::get('/placements/{placement}/recommendation', [PklPlacementController::class, 'recommendation'])
            ->name('placements.recommendation');
        Route::post('/workplaces/{workplace}/memorandums', [PklWorkplaceController::class, 'storeMemorandum'])
            ->name('workplaces.memorandums.store');
        Route::delete('/memorandums/{memorandum}', [PklWorkplaceController::class, 'destroyMemorandum'])
            ->name('memorandums.destroy');
        Route::patch('/memorandums/{memorandum}/visibility', [PklWorkplaceController::class, 'updateMemorandumVisibility'])
            ->name('memorandums.visibility');
        Route::get('/memorandums/{memorandum}/download', [PklWorkplaceController::class, 'downloadMemorandum'])
            ->name('memorandums.download');
    });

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
