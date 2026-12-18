<?php

namespace App\Http\Requests\Teacher;

use App\Models\AssignmentExtension;
use App\Services\DeadlineService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

// [M3 - Người 3] Duyệt (hạn mới = hạn học viên xin, không sửa được) hoặc từ chối (cần lý do) yêu cầu gia hạn (2.1.18)
class ExtensionDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->routeIs('*.approve')
            ? []
            : ['reject_reason' => ['required', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return [
            'approved_deadline.required' => 'Vui lòng chọn hạn nộp mới.',
            'approved_deadline.date' => 'Hạn nộp mới không đúng định dạng ngày giờ.',
            'reject_reason.required' => 'Vui lòng nhập lý do từ chối.',
            'reject_reason.max' => 'Lý do từ chối không được vượt quá 2000 ký tự.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        if (! $this->routeIs('*.approve')) {
            return;
        }

        $validator->after(function (Validator $validator) {
            $extension = $this->route('extension');
            $teacher = $this->user();
            if (! $extension instanceof AssignmentExtension || ! $teacher) {
                return;
            }

            $extension->loadMissing('distribution.lessonSession.courseClass');
            if ($extension->status !== AssignmentExtension::PENDING
                || (int) $extension->distribution?->user_id !== (int) $teacher->id) {
                return;
            }

            $distribution = $extension->distribution;
            $class = $distribution->lessonSession?->courseClass;
            $current = app(DeadlineService::class)->forStudent($distribution, $extension->user_id);
            // Hạn nộp mới tự động lấy theo hạn học viên xin trong yêu cầu gia hạn (giảng viên không sửa)
            if (! $extension->desired_deadline) {
                $validator->errors()->add('approved_deadline', 'Yêu cầu gia hạn không có hạn học viên xin, vui lòng từ chối yêu cầu này.');
                return;
            }
            $deadline = Carbon::parse($extension->desired_deadline);

            if (($current && $deadline->lte($current)) || $deadline->lte(now())) {
                $validator->errors()->add('approved_deadline', 'Hạn học viên xin đã qua hoặc không sau hạn nộp hiện tại nên không thể duyệt, vui lòng từ chối yêu cầu này.');
                return;
            }

            if ($class?->end_date && $deadline->gt(Carbon::parse($class->end_date)->endOfDay())) {
                $validator->errors()->add('approved_deadline', 'Hạn học viên xin sau ngày kết thúc lớp nên không thể duyệt, vui lòng từ chối yêu cầu này.');
            }
        });
    }
}
