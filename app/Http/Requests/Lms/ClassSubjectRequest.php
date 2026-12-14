<?php

namespace App\Http\Requests\Lms;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class ClassSubjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::guard('lms')->user();
        $role = $this->routeIs('lms.guru.kelas.index') ? 'guru' : 'siswa';

        return $user instanceof User && $user->is_active && $user->hasModuleRole('lms', $role);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['nullable', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['nullable', 'in:Ganjil,Genap'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array{academic_year: string, semester: string, search: string} */
    public function filters(): array
    {
        $year = now()->month >= 7 ? now()->year : now()->year - 1;

        return [
            'academic_year' => $this->validated('academic_year') ?? $year.'/'.($year + 1),
            'semester' => $this->validated('semester') ?? (now()->month >= 7 ? 'Ganjil' : 'Genap'),
            'search' => $this->validated('search') ?? '',
        ];
    }
}
