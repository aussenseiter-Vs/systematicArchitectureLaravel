<?php

namespace App\Http\Requests\Lms;

use App\Models\LearningTask;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class TaskWriteRequest extends FormRequest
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
        $task = $this->route('task');
        $assignment = $this->route('assignment');

        return $task instanceof LearningTask
            ? Gate::forUser($user)->allows('update', $task)
            : $assignment instanceof TeachingAssignment && Gate::forUser($user)->allows('create', [LearningTask::class, $assignment]);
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
            'instructions' => ['nullable', 'string', 'max:20000'],
            'due_at' => ['required', 'date', Rule::when($this->filled('opens_at'), 'after_or_equal:opens_at')],
            'opens_at' => ['nullable', 'date'],
            'is_open' => ['required', 'boolean'],
            'is_group' => ['sometimes', 'boolean'],
            'remove_file' => ['sometimes', 'boolean'],
            'file' => self::attachmentRules(),
        ];
    }

    /** @return list<mixed> */
    public static function attachmentRules(): array
    {
        return ['nullable', File::types(['pdf', 'txt', 'png', 'jpg', 'jpeg', 'docx', 'pptx', 'xlsx', 'zip'])->max(10240),
            'extensions:pdf,txt,png,jpg,jpeg,docx,pptx,xlsx,zip'];
    }
}
