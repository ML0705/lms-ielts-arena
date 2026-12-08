<?php

namespace App\Http\Requests\Teacher;

use App\Services\AssignmentDistributionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * [M3 - Người 3] Kiểm tra hợp lệ cấu hình giao bài (2.1.11 - HĐ10).
 */
class StoreAssignmentDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUnlimited = $this->boolean('is_unlimited');

        return [
            'course_class_id'    => ['required', 'integer', 'exists:course_classes,id'],
            'assignment_type_id' => ['required', 'integer', Rule::in([1, 2]), 'exists:assignment_types,id'],
            'lesson_session_id'  => ['required', 'integer', 'exists:lesson_sessions,id'],
            'open_time'          => ['required', 'date'],
            'close_time'         => ['required', 'date', 'after:open_time'],
            'duration_minutes'   => ['required', 'integer', 'min:1', 'max:480'],
            'is_unlimited'       => ['nullable', 'boolean'],
            'max_attempts'       => $isUnlimited
                ? ['nullable', 'integer', 'min:0']
                : ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_class_id.required'    => 'Vui lòng chọn lớp học cần giao.',
            'course_class_id.exists'      => 'Lớp học được chọn không tồn tại.',
            'assignment_type_id.required' => 'Vui lòng chọn loại bài tập.',
            'assignment_type_id.in'       => 'Loại bài tập chỉ có thể là Bài tập về nhà hoặc Bài tập trên lớp.',
            'assignment_type_id.exists'   => 'Loại bài tập không hợp lệ.',
            'lesson_session_id.required'  => 'Vui lòng chọn buổi học cần giao.',
            'lesson_session_id.exists'    => 'Buổi học được chọn không hợp lệ.',
            'open_time.required'          => 'Vui lòng nhập thời gian mở bài.',
            'open_time.date'              => 'Thời gian mở bài không đúng định dạng ngày giờ.',
            'close_time.required'         => 'Vui lòng nhập thời gian đóng bài.',
            'close_time.date'             => 'Thời gian đóng bài không đúng định dạng ngày giờ.',
            'close_time.after'            => 'Thời gian đóng bài phải sau thời gian mở bài.',
            'duration_minutes.required'   => 'Vui lòng nhập thời gian làm bài (phút).',
            'duration_minutes.integer'    => 'Thời gian làm bài phải là số nguyên dương.',
            'duration_minutes.min'        => 'Thời gian làm bài tối thiểu là 1 phút.',
            'duration_minutes.max'        => 'Thời gian làm bài tối đa là 480 phút.',
            'max_attempts.required'       => 'Vui lòng nhập số lần làm lại hoặc chọn "Không giới hạn".',
            'max_attempts.integer'        => 'Số lần làm lại phải là số nguyên.',
            'max_attempts.min'            => 'Số lần làm lại tối thiểu là 1 (hoặc chọn "Không giới hạn").',
            'max_attempts.max'            => 'Số lần làm lại không vượt quá 100.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! Auth::check()) {
                return;
            }

            $errors = app(AssignmentDistributionService::class)->validateBusinessRules(
                Auth::user(),
                $this->all()
            );

            foreach ($errors as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }
}
