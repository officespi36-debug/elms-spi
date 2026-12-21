<?php

namespace App\Http\Requests\Student;

class LearningSessionHeartbeatRequest extends LearningSessionActionRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'visible' => ['required', 'boolean'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
