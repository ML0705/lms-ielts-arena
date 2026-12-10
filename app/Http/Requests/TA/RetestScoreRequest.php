<?php

namespace App\Http\Requests\TA;

use Illuminate\Foundation\Http\FormRequest;

// [M2 - Người 2] Điểm test lại (2.1.16): 0-9, bước 0.5, được để trống kỹ năng không thi nhưng phải có ít nhất 1 kỹ năng.
// Không có ô Overall: hệ thống tự tính.
class RetestScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // đã chặn bằng middleware role:ta và class.assigned
    }

    public function rules(): array
    {
        $score = ['nullable', 'numeric', 'min:0', 'max:9', 'multiple_of:0.5'];

        return [
            're_l' => [...$score, 'required_without_all:re_r,re_w,re_s'],
            're_r' => $score, 're_w' => $score, 're_s' => $score,
        ];
    }

    public function attributes(): array
    {
        return [
            're_l' => 'Listening',
            're_r' => 'Reading',
            're_w' => 'Writing',
            're_s' => 'Speaking',
        ];
    }

    public function messages(): array
    {
        return [
            're_l.required_without_all' => 'Nhập ít nhất một kỹ năng.',
            '*.numeric' => ':attribute phải là số hợp lệ.',
            '*.min' => ':attribute phải từ 0 đến 9.',
            '*.max' => ':attribute phải từ 0 đến 9.',
            '*.multiple_of' => ':attribute phải theo bước 0.5.',
        ];
    }
}
