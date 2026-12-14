<?php

namespace App\Http\Requests\Lms;

use App\Models\LearningMaterial;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;

class SaveLearningMaterialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::guard('lms')->user();
        if (! $user instanceof User) {
            return false;
        }

        $material = $this->route('material');
        if ($material instanceof LearningMaterial) {
            return Gate::forUser($user)->allows('update', $material);
        }

        $assignment = $this->route('assignment');

        return $assignment instanceof TeachingAssignment
            && Gate::forUser($user)->allows('create', [LearningMaterial::class, $assignment]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'access_mode' => ['required', 'in:free,sequential,manual,scheduled'],
            'opens_at' => ['nullable', 'required_if:access_mode,scheduled', 'date'],
            'manually_open' => ['sometimes', 'boolean'],
            'is_global' => ['sometimes', 'boolean'],
            'remove_file' => ['sometimes', 'boolean'],
            'file' => ['nullable', File::types(['pdf', 'txt', 'png', 'jpg', 'jpeg', 'docx', 'pptx', 'xlsx', 'mp4'])->max(10240),
                'extensions:pdf,txt,png,jpg,jpeg,docx,pptx,xlsx,mp4'],
        ];
    }
}
