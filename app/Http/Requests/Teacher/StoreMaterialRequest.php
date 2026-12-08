<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

/**
 * [M3 - Người 3] Kiểm tra hợp lệ file tài liệu upload (2.1.9 - hỗ trợ upload nhiều file 1 lần).
 * Định dạng và dung lượng tối đa lấy từ config('lms.upload').
 */
class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mimes = (string) config('lms.upload.material_mimes', 'pdf,doc,docx,xls,xlsx,ppt,pptx');
        $maxKb = (int) config('lms.upload.material_max_kb', 20480);

        return [
            'class_id' => ['required', 'integer', 'exists:course_classes,id'],
            'files'    => ['required_without:file', 'array', 'min:1'],
            'files.*'  => ['required', 'file', 'mimes:' . $mimes, 'max:' . $maxKb],
            'file'     => ['nullable', 'file', 'mimes:' . $mimes, 'max:' . $maxKb],
            'titles'   => ['nullable', 'array'],
            'titles.*' => ['nullable', 'string', 'max:255'],
            'title'    => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        $extensions = array_filter(array_map(
            fn (string $ext) => '.' . strtolower(trim($ext)),
            explode(',', (string) config('lms.upload.material_mimes', 'pdf,doc,docx,xls,xlsx,ppt,pptx'))
        ));
        $mimesLabel = implode(', ', $extensions);
        $maxMb = (int) ceil(((int) config('lms.upload.material_max_kb', 20480)) / 1024);

        return [
            'class_id.required'        => 'Không xác định được lớp học.',
            'class_id.exists'          => 'Lớp học không tồn tại.',
            'files.required_without'   => 'Vui lòng chọn ít nhất 1 file tài liệu để tải lên.',
            'files.array'              => 'Danh sách file tải lên không hợp lệ.',
            'files.min'                => 'Vui lòng chọn ít nhất 1 file tài liệu để tải lên.',
            'files.*.required'         => 'File tài liệu không hợp lệ.',
            'files.*.file'             => 'File tài liệu không hợp lệ.',
            'files.*.mimes'            => "File không đúng định dạng (Chỉ cho phép: {$mimesLabel}).",
            'files.*.max'              => "File vượt quá dung lượng cho phép (Tối đa {$maxMb}MB/file).",
            'file.mimes'               => "File không đúng định dạng (Chỉ cho phép: {$mimesLabel}).",
            'file.max'                 => "File vượt quá dung lượng cho phép (Tối đa {$maxMb}MB/file).",
            'titles.*.max'             => 'Tiêu đề tài liệu không được vượt quá 255 ký tự.',
            'title.max'                => 'Tiêu đề tài liệu không được vượt quá 255 ký tự.',
        ];
    }
}
