<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class LearningSessionActionRequest extends FormRequest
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
        ];
    }
}
