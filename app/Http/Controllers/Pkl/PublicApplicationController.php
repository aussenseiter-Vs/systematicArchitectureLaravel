<?php

namespace App\Http\Controllers\Pkl;

use App\Http\Controllers\Controller;
use App\Models\PklApplication;
use App\Models\PklPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicApplicationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('pkl/applications/create', [
            'partners' => PklPartner::query()
                ->whereHas('memoranda')
                ->orderBy('name')
                ->get(['id', 'name', 'business_field']),
            'flash' => ['success' => session('success')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'partner_option' => ['required', Rule::in(['existing', 'new'])],
            'pkl_partner_id' => [
                'nullable',
                'required_if:partner_option,existing',
                'integer',
                Rule::exists('pkl_partners', 'id'),
            ],
            'proposed_partner_name' => ['nullable', 'required_if:partner_option,new', 'string', 'max:255'],
            'proposed_partner_business_field' => ['nullable', 'string', 'max:255'],
            'proposed_partner_address' => ['nullable', 'required_if:partner_option,new', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'pkl_partner_id.required_if' => 'Pilih mitra yang tersedia.',
            'proposed_partner_name.required_if' => 'Nama tempat PKL baru wajib diisi.',
            'proposed_partner_address.required_if' => 'Alamat tempat PKL baru wajib diisi.',
        ]);

        if ($validated['partner_option'] === 'existing'
            && ! PklPartner::query()->whereKey($validated['pkl_partner_id'])->whereHas('memoranda')->exists()) {
            throw ValidationException::withMessages([
                'pkl_partner_id' => 'Mitra yang dipilih tidak tersedia untuk pengajuan.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            PklApplication::create([
                'pkl_partner_id' => $validated['partner_option'] === 'existing' ? $validated['pkl_partner_id'] : null,
                'applicant_name' => $validated['applicant_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'class_name' => $validated['class_name'] ?? null,
                'proposed_partner_name' => $validated['partner_option'] === 'new' ? $validated['proposed_partner_name'] : null,
                'proposed_partner_business_field' => $validated['partner_option'] === 'new'
                    ? ($validated['proposed_partner_business_field'] ?? null)
                    : null,
                'proposed_partner_address' => $validated['partner_option'] === 'new'
                    ? $validated['proposed_partner_address']
                    : null,
                'note' => $validated['note'] ?? null,
                'status' => 'pending',
            ]);
        });

        return to_route('pkl.applications.create')
            ->with('success', 'Pengajuan berhasil dikirim. Tim PKL akan menghubungi Anda melalui email yang dicantumkan.');
    }
}
