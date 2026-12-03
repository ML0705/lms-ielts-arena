@extends('layouts.app')

@section('title', 'Giao bài tập cho lớp học')

@section('content')
<div class="space-y-6">
    <div>
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Quay lại ngân hàng đề
        </x-button>
    </div>

    <x-card :accent="true">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Đang chọn bài tập / đề thi:</div>
        <h2 class="text-xl font-bold text-slate-800 mt-1">{{ $exam->title }}</h2>
        <p class="text-sm text-slate-500 mt-1">
            Số lượng câu hỏi: <strong class="text-slate-800">{{ $exam->questions_count ?? $exam->questions->count() }} câu</strong>
        </p>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5">
            <x-card title="THIẾT LẬP GIAO BÀI">
                <form action="{{ route('teacher.assignments.assign.store', $exam->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="exam_id" value="{{ $exam->id }}">

                    <x-form-input
                        name="course_class_id"
                        type="select"
                        label="Chọn lớp học nhận bài"
                        :required="true"
                    >
                        <option value="">-- Chọn lớp học --</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ old('course_class_id') == $class->id ? 'selected' : '' }}>
                                {{ $class->class_code ?? $class->id }} - {{ $class->class_name }}
                            </option>
                        @endforeach
                    </x-form-input>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form-input
                            name="lesson_session_id"
                            type="select"
                            label="Chọn buổi học nhận bài"
                            :required="true"
                        >
                            <option value="">-- Chọn một buổi học cụ thể --</option>
                            @foreach($classes as $class)
                                <optgroup label="Lớp: {{ $class->class_name }}">
                                    @foreach($class->lessonSessions as $session)
                                        <option value="{{ $session->id }}" {{ old('lesson_session_id') == $session->id ? 'selected' : '' }}>
                                            Buổi học ngày: {{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m/Y') }} (Mã buổi: #{{ $session->id }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-form-input>

                        <x-form-input
                            name="duration_minutes"
                            type="number"
                            label="Thời gian làm bài (Phút)"
                            :value="$exam->duration ?? 60"
                            min="1"
                            placeholder="Ví dụ: 45, 60, 90..."
                            :required="true"
                        />
                    </div>

                    <x-form-input
                        name="start_time"
                        type="datetime-local"
                        label="Thời gian bắt đầu mở đề"
                        help="Học viên không thể vào thi trước thời gian này."
                        :required="true"
                    />

                    <x-form-input
                        name="due_time"
                        type="datetime-local"
                        label="Thời gian kết thúc hạn nộp"
                        :required="true"
                    />

                    <x-form-input
                        name="max_attempts"
                        type="number"
                        label="Giới hạn số lần làm lại bài"
                        value="1"
                        min="0"
                        help="Nhập 0 nếu muốn cho phép học viên làm bài không giới hạn số lần."
                        :required="true"
                    />

                    <x-button type="submit" variant="primary" size="lg" class="w-full">
                        Xác nhận giao cho lớp
                    </x-button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-7">
            <x-card title="DANH SÁCH LỚP ĐANG GIAO ĐỀ NÀY" :padding="false">
                <x-table :headers="[
                    ['label' => 'STT', 'class' => 'text-center w-16'],
                    ['label' => 'Tên Lớp Học', 'class' => 'text-left'],
                    ['label' => 'Buổi học', 'class' => 'text-left'],
                    ['label' => 'Bắt đầu mở', 'class' => 'text-center'],
                    ['label' => 'Hạn cuối nộp', 'class' => 'text-center'],
                    ['label' => 'Hành động', 'class' => 'text-center'],
                ]">
                    @forelse ($exam->distributions as $dist)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 text-center">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3 font-bold text-slate-800">
                                {{ $dist->lessonSession->courseClass->class_name ?? 'Không rõ lớp' }}
                            </td>
                            <td class="px-3 py-3 text-slate-500">
                                @if($dist->lessonSession && $dist->lessonSession->courseClass)
                                    Buổi ngày: {{ \Carbon\Carbon::parse($dist->lessonSession->lesson_date)->format('d/m/Y') }}
                                @else
                                    Chưa chỉ định buổi học
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center text-xs">{{ $dist->open_time ? $dist->open_time->format('H:i d/m/Y') : '---' }}</td>
                            <td class="px-3 py-3 text-center text-xs">{{ $dist->close_time ? $dist->close_time->format('H:i d/m/Y') : '---' }}</td>
                            <td class="px-3 py-3 text-center">
                                <x-confirm-modal
                                    :action="route('teacher.assignments.destroy', $dist->id)"
                                    method="DELETE"
                                    title="Xác nhận hủy giao bài"
                                    message="Bạn có chắc chắn muốn hủy giao bài kiểm tra này?"
                                    confirm-text="Hủy giao"
                                    variant="danger"
                                >
                                    <x-slot:trigger>
                                        <x-button variant="outline-danger" size="xs">Hủy giao</x-button>
                                    </x-slot:trigger>
                                </x-confirm-modal>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Đề thi này chưa được giao cho lớp học nào.</td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
@endsection
