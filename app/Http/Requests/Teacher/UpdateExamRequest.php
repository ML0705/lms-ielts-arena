<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [M3 - Người 3] Quy trình 2.1.10: kiểm tra dữ liệu cập nhật bài tập trong Ngân hàng đề.
 */
class UpdateExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'passages'    => ['required', 'array', 'min:1'],
            'questions'   => ['required', 'array', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'     => 'Vui lòng nhập tên bài tập.',
            'title.max'          => 'Tên bài tập không được vượt quá 255 ký tự.',
            'passages.required'  => 'Bài tập phải có ít nhất 1 đoạn văn.',
            'passages.min'       => 'Bài tập phải có ít nhất 1 đoạn văn.',
            'questions.required' => 'Bài tập phải có ít nhất 1 câu hỏi.',
            'questions.min'      => 'Bài tập phải có ít nhất 1 câu hỏi.',
        ];
    }
}
