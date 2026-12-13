<?php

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
