<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

// [M1 - Người 1] Quy trình 2.1.3: kiểm tra dữ liệu tạo/sửa khóa học.
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Đã chặn bằng middleware auth + role:admin
    }

    public function rules(): array
    {
        $scoreRule = ['nullable', 'numeric', 'min:0', 'max:9', 'multiple_of:0.5'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'duration' => ['required', 'regex:/^\d+$/', 'integer', 'min:1', 'max:100'],
            'target_listening' => [...$scoreRule, 'required_without_all:target_reading,target_writing,target_speaking'],
            'target_reading' => $scoreRule,
            'target_writing' => $scoreRule,
            'target_speaking' => $scoreRule,
        ];
    }

    public function messages(): array
    {
        $durationInvalid = 'Thời lượng khóa học không hợp lệ (chỉ nhập số nguyên dương từ 1 đến 100).';

        $messages = [
            'name.required' => 'Chưa nhập tên khóa học.',
            'name.max' => 'Tên khóa học không được vượt quá 255 ký tự.',
            'description.required' => 'Chưa nhập mô tả khóa học.',
            'duration.required' => 'Chưa nhập thời lượng khóa học.',
            'duration.regex' => $durationInvalid,
            'duration.integer' => $durationInvalid,
            'duration.min' => $durationInvalid,
            'duration.max' => $durationInvalid,
            'target_listening.required_without_all' => 'Chưa nhập mục tiêu đầu ra (chọn ít nhất một kỹ năng).',
        ];

        foreach ([
            'target_listening' => 'Listening',
            'target_reading' => 'Reading',
            'target_writing' => 'Writing',
            'target_speaking' => 'Speaking',
        ] as $field => $label) {
            $messages["{$field}.numeric"] = "Mục tiêu {$label} phải là số từ 0 đến 9.";
            $messages["{$field}.min"] = "Mục tiêu {$label} không được nhỏ hơn 0.";
            $messages["{$field}.max"] = "Mục tiêu {$label} không được vượt quá 9.";
            $messages["{$field}.multiple_of"] = "Mục tiêu {$label} phải theo bước 0.5 (ví dụ: 5.0, 5.5, 6.0...).";
        }

        return $messages;
    }
}
