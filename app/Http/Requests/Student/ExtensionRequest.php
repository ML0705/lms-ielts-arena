<?php

namespace App\Http\Requests\Student;

use App\Models\AssignmentDistribution;
use App\Services\DeadlineService;
use App\Services\ExtensionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

// [M3 - Người 3] Form xin gia hạn (2.1.18).
class ExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'desired_deadline' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:'.config('lms.upload.evidence_mimes'), 'max:'.config('lms.upload.evidence_max_kb')],
        ];
    }

    public function messages(): array
    {
        return [
            'desired_deadline.required' => 'Vui lòng chọn hạn muốn gia hạn đến.',
            'desired_deadline.date' => 'Hạn muốn gia hạn không đúng định dạng ngày giờ.',
            'reason.required' => 'Vui lòng nhập lý do xin gia hạn.',
            'reason.max' => 'Lý do xin gia hạn không được vượt quá 2000 ký tự.',
            'evidence.file' => 'File minh chứng không hợp lệ.',
            'evidence.mimes' => 'File minh chứng chỉ hỗ trợ định dạng: .pdf, .jpg, .jpeg, .png.',
            'evidence.max' => 'Dung lượng file minh chứng không được vượt quá 2MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('desired_deadline')) {
                return;
            }

            $distribution = $this->route('distribution');
            $student = $this->user();
            if (! $distribution instanceof AssignmentDistribution || ! $student) {
                return;
            }

            if (app(ExtensionService::class)->reasonCannotRequest($distribution, $student) !== null) {
                return;
            }

            $distribution->loadMissing('lessonSession.courseClass');
            $class = $distribution->lessonSession?->courseClass;
            $current = app(DeadlineService::class)->forStudent($distribution, $student->id);
            $desired = Carbon::parse($this->input('desired_deadline'));

            if ($current && $desired->lte($current)) {
                $validator->errors()->add('desired_deadline', 'Hạn muốn gia hạn phải sau hạn nộp hiện tại.');
                return;
            }

            if ($class?->end_date && $desired->gt(Carbon::parse($class->end_date)->endOfDay())) {
                $validator->errors()->add('desired_deadline', 'Hạn muốn gia hạn không được sau ngày kết thúc lớp.');
            }
        });
    }
}
