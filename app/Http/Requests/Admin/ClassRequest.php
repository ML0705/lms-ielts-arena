<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use App\Services\ClassService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// [M1 - Người 1] Quy trình 2.1.4: kiểm tra dữ liệu tạo/sửa lớp học.
// Tên lớp do hệ thống tự sinh; lịch học gồm các thứ trong tuần + giờ bắt đầu (mỗi buổi đúng 2 tiếng).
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

        foreach (['room', 'description', 'start_time'] as $field) {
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
        $startDateRules = ['required', 'date'];
        $currentStart = $this->route('class')?->start_date?->format('Y-m-d');
        // Sửa lớp: được giữ nguyên ngày mở lớp cũ; đổi ngày thì không được chọn ngày trong quá khứ
        if ($this->isMethod('POST') || $this->input('start_date') !== $currentStart) {
            $startDateRules[] = 'after_or_equal:today';
        }

        $rules = [
            'study_days' => ['required', 'array', 'min:1', 'max:7'],
            'study_days.*' => ['integer', 'distinct', 'between:1,7'],
            // Giờ kết thúc = giờ bắt đầu + 2 tiếng nên giờ bắt đầu muộn nhất là 22:00
            'start_time' => ['required', 'date_format:H:i', 'before_or_equal:22:00'],
            'start_date' => $startDateRules,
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
            'study_days.required' => 'Vui lòng chọn ít nhất một thứ học trong tuần.',
            'study_days.array' => 'Thứ học không hợp lệ.',
            'study_days.min' => 'Vui lòng chọn ít nhất một thứ học trong tuần.',
            'study_days.max' => 'Chỉ được chọn tối đa 7 thứ học trong tuần.',
            'study_days.*.integer' => 'Thứ học không hợp lệ.',
            'study_days.*.distinct' => 'Thứ học bị trùng.',
            'study_days.*.between' => 'Thứ học không hợp lệ.',
            'start_time.required' => 'Giờ bắt đầu buổi học không được bỏ trống.',
            'start_time.date_format' => 'Giờ bắt đầu không hợp lệ (định dạng HH:MM, ví dụ 20:00).',
            'start_time.before_or_equal' => 'Giờ bắt đầu muộn nhất là 22:00 (mỗi buổi học kéo dài 2 tiếng).',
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
            if ($validator->errors()->hasAny(['course_id', 'start_date', 'study_days', 'study_days.*'])) {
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
                $classService->normalizeStudyDays($this->input('study_days', []))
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
