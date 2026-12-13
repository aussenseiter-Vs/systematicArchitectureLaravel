<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\SpmbApplicant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['application_number' => ['nullable', 'string', 'max:17']]);
        $number = strtoupper(trim($data['application_number'] ?? ''));
        $result = $number === '' ? null : SpmbApplicant::where('application_number', $number)
            ->first(['application_number', 'intended_program', 'status']);

        return Inertia::render('spmb/index', ['filters' => ['application_number' => $number], 'result' => $result]);
    }
}
