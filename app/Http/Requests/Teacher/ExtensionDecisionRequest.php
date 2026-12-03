<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

// [M3 - Người 3] Duyệt (cần hạn mới) hoặc từ chối (cần lý do) yêu cầu gia hạn (2.1.18)
class ExtensionDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->routeIs('*.approve')
            ? ['approved_deadline' => ['required', 'date', 'after:now']]
            : ['reject_reason' => ['required', 'string', 'max:2000']];
    }
}
