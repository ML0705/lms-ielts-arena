<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use App\Services\ClassService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// [M1 - Người 1] Quy trình 2.1.4: kiểm tra dữ liệu tạo/sửa lớp học.
class ClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Đã chặn bằng middleware auth + role:admin
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->filled('start_date') && $this->filled('start_time')) {
            $merge['start_date'] = $this->input('start_time');
        }

        foreach (['class_name', 'room', 'description'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $rules = [
            'class_name' => ['required', 'string', 'max:255'],
            'sessions_per_week' => ['required', 'integer', 'min:1', 'max:7'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date'],
            'room' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isMethod('POST')) {
            $rules['course_id'] = [
                'required',
                Rule::exists('courses', 'id')->where(fn ($query) => $query->where('is_hidden', false)),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Vui lòng chọn khóa học.',
            'course_id.exists' => 'Khóa học không tồn tại hoặc đang bị ẩn.',
            'class_name.required' => 'Tên lớp học không được bỏ trống.',
            'class_name.max' => 'Tên lớp học không được vượt quá 255 ký tự.',
            'sessions_per_week.required' => 'Số buổi học trong tuần không được bỏ trống.',
            'sessions_per_week.integer' => 'Số buổi học trong tuần phải là số nguyên từ 1 đến 7.',
            'sessions_per_week.min' => 'Số buổi học trong tuần phải từ 1 đến 7 buổi.',
            'sessions_per_week.max' => 'Số buổi học trong tuần phải từ 1 đến 7 buổi.',
            'start_date.required' => 'Thời gian mở lớp học không được bỏ trống.',
            'start_date.date' => 'Thời gian mở lớp học không hợp lệ.',
            'start_date.after_or_equal' => 'Thời gian mở lớp học không được ở trong quá khứ.',
            'end_date.required' => 'Thời gian kết thúc lớp học không được bỏ trống.',
            'end_date.date' => 'Thời gian kết thúc lớp học không hợp lệ.',
            'room.max' => 'Phòng học không được vượt quá 255 ký tự.',
            'description.max' => 'Thông tin mô tả chung không được vượt quá 2000 ký tự.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['course_id', 'start_date', 'sessions_per_week'])) {
                return;
            }

            $course = $this->isMethod('POST')
                ? Course::find($this->input('course_id'))
                : $this->route('class')?->course;

            if (! $course) {
                return;
            }

            $classService = app(ClassService::class);
            $calculatedEndDate = $classService->calculateEndDate(
                $course,
                (string) $this->input('start_date'),
                (int) $this->input('sessions_per_week')
            );

            if ($calculatedEndDate === null) {
                $validator->errors()->add(
                    $this->isMethod('POST') ? 'course_id' : 'start_date',
                    'Khóa học này chưa có thời lượng hợp lệ để tự động tính số buổi học.'
                );

                return;
            }

            if ($this->filled('end_date') && ! $validator->errors()->has('end_date')) {
                $submittedEndDate = Carbon::parse((string) $this->input('end_date'))->startOfDay();
                if ($submittedEndDate->lt($calculatedEndDate)) {
                    $validator->errors()->add(
                        'end_date',
                        'Ngày kết thúc lớp học phải lớn hơn hoặc bằng ngày kết thúc hệ thống tự tính (' . $calculatedEndDate->format('d/m/Y') . ').'
                    );
                }
            }
        });
    }
}
