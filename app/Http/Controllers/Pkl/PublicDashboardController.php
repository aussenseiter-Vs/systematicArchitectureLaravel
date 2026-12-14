<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklMemorandum;
use App\Models\PklPartner;
use Inertia\Inertia;
use Inertia\Response;

class PublicDashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('pkl/index', [
            'statistics' => [
                'partners' => PklPartner::query()->whereHas('memoranda')->count(),
                'agreements' => PklMemorandum::query()->count(),
                'publicFiles' => PklMemorandum::query()->where('is_public', true)->whereNotNull('file_path')->count(),
            ],
        ]);
    }
}
