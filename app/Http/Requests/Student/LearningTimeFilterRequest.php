<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class LearningTimeFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'range' => ['nullable', 'string', 'in:7d,30d,90d,this_month,all,custom'],
            'period' => ['nullable', 'string', 'in:7d,30d,90d,this_month,all,custom'],
            'granularity' => ['nullable', 'string', 'in:daily,weekly,monthly'],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:today', 'required_with:from'],
            'course_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $range = $this->input('range', $this->input('period'));
            if ($range === 'custom' && (!$this->filled('from') || !$this->filled('to'))) {
                $validator->errors()->add('from', 'A custom date range requires both from and to dates.');
            }
            if ($this->filled('from') && $this->filled('to')) {
                try {
                    $from = \Carbon\Carbon::parse($this->input('from'));
                    $to = \Carbon\Carbon::parse($this->input('to'));
                    if ($from->diffInDays($to) > 365) {
                        $validator->errors()->add('to', 'The selected date range may not exceed 366 days.');
                    }
                } catch (\Throwable) {
                    // The format rules report malformed dates.
                }
            }
        });
    }
}
