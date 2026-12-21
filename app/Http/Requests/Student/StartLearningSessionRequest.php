<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StartLearningSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'session_key' => ['required', 'uuid'],
            'tab_key' => ['required', 'string', 'min:16', 'max:64'],
            'course_id' => ['nullable', 'integer', 'min:1'],
            'lesson_id' => ['nullable', 'integer', 'min:1'],
            'activity_type' => ['required', 'string', 'in:lesson,document,quiz,assignment,other'],
        ];
    }
}
