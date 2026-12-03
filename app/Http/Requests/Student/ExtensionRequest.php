<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

// [M3 - Người 3] Form xin gia hạn (2.1.18). Hạn so với hạn hiện tại và ngày kết thúc lớp kiểm tra trong ExtensionService.
class ExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'desired_deadline' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:'.config('lms.upload.evidence_mimes'), 'max:'.config('lms.upload.evidence_max_kb')],
        ];
    }
}
