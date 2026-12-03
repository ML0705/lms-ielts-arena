<?php

namespace App\Http\Requests\TA;

use Illuminate\Foundation\Http\FormRequest;

// [M2 - Người 2] Điểm giữa/cuối khóa (2.1.17): 0-9, bước 0.5, được để trống kỹ năng nhưng phải có ít nhất 1 kỹ năng.
class ExamScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $score = ['nullable', 'numeric', 'min:0', 'max:9', 'multiple_of:0.5'];

        return [
            'type' => ['required', 'in:midterm,final'],
            'listening' => [...$score, 'required_without_all:reading,writing,speaking'],
            'reading' => $score, 'writing' => $score, 'speaking' => $score,
        ];
    }

    public function messages(): array
    {
        return ['listening.required_without_all' => 'Nhập ít nhất một kỹ năng.'];
    }
}
