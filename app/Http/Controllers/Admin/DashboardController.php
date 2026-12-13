<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'statistics' => [
                'totalUsers' => User::query()->count(),
                'activeUsers' => User::query()->where('is_active', true)->count(),
                'modules' => Module::query()->count(),
            ],
        ]);
    }
}
