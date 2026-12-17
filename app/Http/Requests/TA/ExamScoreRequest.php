<?php

namespace App\Http\Requests\TA;

use Illuminate\Foundation\Http\FormRequest;

// [M2 - Người 2] Điểm giữa/cuối khóa (2.1.17): 0-9, bước 0.5, bắt buộc nhập đủ cả 4 kỹ năng.
class ExamScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('ta.classes.exam-scores.index', [
            'class' => $this->route('class'),
            'tab' => $this->input('type') === 'final' ? 'final' : 'midterm',
        ]);
    }

    public function rules(): array
    {
        $score = ['required', 'numeric', 'min:0', 'max:9', 'multiple_of:0.5'];

        return [
            'type' => ['required', 'in:midterm,final'],
            'listening' => $score, 'reading' => $score, 'writing' => $score, 'speaking' => $score,
        ];
    }

    public function attributes(): array
    {
        return [
            'listening' => 'Listening',
            'reading' => 'Reading',
            'writing' => 'Writing',
            'speaking' => 'Speaking',
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập điểm :attribute.',
            '*.numeric' => ':attribute phải là số hợp lệ.',
            '*.min' => ':attribute phải từ 0 đến 9.',
            '*.max' => ':attribute phải từ 0 đến 9.',
            '*.multiple_of' => ':attribute phải theo bước 0.5.',
        ];
    }
}
