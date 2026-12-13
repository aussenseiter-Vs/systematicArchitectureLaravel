<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\SpmbApplicant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PublicApplicationController extends Controller
{
    private const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    private const PROGRAMS = [
        'Perhotelan',
        'Pengembangan Perangkat Lunak Dan Gim',
        'Akuntansi',
    ];

    public function create(): Response
    {
        return Inertia::render('spmb/applications/create', [
            'religions' => self::RELIGIONS,
            'programs' => self::PROGRAMS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'religion' => ['required', Rule::in(self::RELIGIONS)],
            'address' => ['required', 'string', 'max:2000'],
            'parent_name' => ['required', 'string', 'max:255'],
            'previous_school' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\- ]+$/'],
            'intended_program' => ['required', Rule::in(self::PROGRAMS)],
        ]);
        $applicant = DB::transaction(fn () => SpmbApplicant::create([
            ...$data,
            'application_number' => 'SPMB-'.Str::upper(Str::random(12)),
            'status' => SpmbApplicant::STATUS_PENDING,
        ]));

        return to_route('spmb.applications.success', $applicant->application_number);
    }

    public function success(string $applicationNumber): Response
    {
        $application = SpmbApplicant::where('application_number', $applicationNumber)
            ->firstOrFail(['application_number', 'intended_program', 'status']);

        return Inertia::render('spmb/applications/success', compact('application'));
    }
}
