<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [M3 - Người 3] Quy trình 2.1.10: kiểm tra file Excel (.xlsx) tải lên khi tạo bài tập.
 */
class StoreExamExcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('lms.upload.exam_excel_max_kb', 5120);

        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'excel_file'  => ['required', 'file', 'mimes:xlsx', 'max:' . $maxKb],
        ];
    }

    public function messages(): array
    {
        $maxMb = (int) ceil(((int) config('lms.upload.exam_excel_max_kb', 5120)) / 1024);

        return [
            'title.required'      => 'Vui lòng nhập tên bài tập.',
            'title.max'           => 'Tên bài tập không được vượt quá 255 ký tự.',
            'excel_file.required' => 'Vui lòng chọn file Excel (.xlsx) theo mẫu để tải lên.',
            'excel_file.file'     => 'Tệp tải lên không hợp lệ.',
            'excel_file.mimes'    => 'File không đúng định dạng (chỉ hỗ trợ tệp Excel .xlsx).',
            'excel_file.max'      => "File vượt quá dung lượng cho phép (tối đa {$maxMb}MB).",
        ];
    }
}
