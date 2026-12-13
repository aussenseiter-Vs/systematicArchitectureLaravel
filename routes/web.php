<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GradePromotionController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Spmb\Admin\ApplicantController as SpmbApplicantController;
use App\Http\Controllers\Spmb\PublicApplicationController;
use App\Http\Controllers\Spmb\PublicDashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::inertia('/pkl', 'modules/entry', [
    'module' => [
        'code' => 'pkl',
        'name' => 'Praktik Kerja Lapangan',
        'description' => 'Portal penempatan dan pendampingan praktik kerja lapangan.',
    ],
])->name('pkl.entry');

Route::get('/spmb', PublicDashboardController::class)->name('spmb.entry');
Route::get('/spmb/applications/create', [PublicApplicationController::class, 'create'])->name('spmb.applications.create');
Route::post('/spmb/applications', [PublicApplicationController::class, 'store'])->name('spmb.applications.store');
Route::get('/spmb/applications/{applicationNumber}/success', [PublicApplicationController::class, 'success'])
    ->name('spmb.applications.success');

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

Route::prefix('spmb/admin')
    ->name('spmb.admin.')
    ->middleware('module.access:spmb,admin')
    ->group(function (): void {
        Route::get('/applicants/export/excel', [SpmbApplicantController::class, 'exportExcel'])->name('applicants.export.excel');
        Route::get('/applicants/export/pdf', [SpmbApplicantController::class, 'exportPdf'])->name('applicants.export.pdf');
        Route::get('/applicants', [SpmbApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/applicants/create', [SpmbApplicantController::class, 'create'])->name('applicants.create');
        Route::post('/applicants', [SpmbApplicantController::class, 'store'])->name('applicants.store');
        Route::get('/applicants/{applicant}/edit', [SpmbApplicantController::class, 'edit'])->name('applicants.edit');
        Route::get('/applicants/{applicant}', [SpmbApplicantController::class, 'show'])->name('applicants.show');
        Route::put('/applicants/{applicant}', [SpmbApplicantController::class, 'update'])->name('applicants.update');
        Route::delete('/applicants/{applicant}', [SpmbApplicantController::class, 'destroy'])->name('applicants.destroy');
        Route::patch('/applicants/{applicant}/payment', [SpmbApplicantController::class, 'updatePayment'])->name('applicants.payment');
        Route::patch('/applicants/{applicant}/paid', [SpmbApplicantController::class, 'markPaid'])->name('applicants.paid');
        Route::patch('/applicants/{applicant}/unpaid', [SpmbApplicantController::class, 'unmarkPaid'])->name('applicants.unpaid');
        Route::patch('/applicants/{applicant}/status', [SpmbApplicantController::class, 'updateStatus'])->name('applicants.status');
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
