@extends('layouts.app')

@section('title', 'Kết quả tổng kết khóa học')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-slate-800">KẾT QUẢ TỔNG KẾT KHÓA HỌC</h2>
        <p class="text-xs font-semibold text-slate-500 mt-0.5">
            Lớp học: {{ $class->class_name }} | Khóa học: {{ $class->course->name ?? 'N/A' }}
        </p>
    </div>

    @if(!$isApproved)
        <x-card class="bg-amber-50 border-l-4 border-l-amber-500 text-center py-8">
            <h3 class="text-lg font-bold text-slate-800 mb-2">Kết quả đang được xử lý</h3>
            <p class="text-sm text-slate-600 max-w-xl mx-auto leading-relaxed">
                Hiện tại, bảng điểm tổng kết và đánh giá đầu ra của bạn đang được Giảng viên và Trợ giảng rà soát, chấm điểm. Kết quả chính thức sẽ hiển thị ngay sau khi được phê duyệt thành công. Vui lòng quay lại sau!
            </p>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
            <div class="md:col-span-4">
                <x-card class="h-full text-center">
                    <div class="w-16 h-16 mx-auto mb-3 rounded-full bg-[#990000] text-white flex items-center justify-center text-xl font-bold">
                        {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">{{ $student->name }}</h3>
                    <p class="text-xs font-mono text-slate-500 mb-4">{{ $student->email }}</p>

                    <hr class="border-slate-200 my-4">

                    <div class="flex items-center justify-center gap-2">
                        <span class="text-sm font-bold text-slate-600">Kết quả đầu ra:</span>
                        <x-badge :status="$outputStatus">{{ mb_strtoupper($outputStatus) }}</x-badge>
                    </div>

                    <div class="text-xs font-mono text-slate-400 mt-3">
                        Đã phê duyệt ngày:
                        {{ $learningResult->approved_date ? \Carbon\Carbon::parse($learningResult->approved_date)->format('d/m/Y') : '--/--/----' }}
                    </div>
                </x-card>
            </div>

            <div class="md:col-span-8">
                <x-card title="CHI TIẾT CHỈ SỐ ĐÁNH GIÁ" class="h-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Điểm số tổng kết</div>
                            <div class="text-2xl font-extrabold text-amber-700 mt-1">
                                {{ isset($learningResult->final_grade) ? number_format($learningResult->final_grade, 2) : '—' }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Yêu cầu khóa học</div>
                            <div class="text-sm font-bold text-slate-800 mt-2">
                                Điểm >= {{ $class->course->output_overall ?? '—' }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-red-200 bg-red-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Số buổi nghỉ học (Vắng)</div>
                            <div class="text-2xl font-bold mt-1 {{ $totalAbsent >= 3 ? 'text-red-700' : 'text-slate-800' }}">
                                {{ $totalAbsent }} buổi
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Số lần thiếu bài tập</div>
                            <div class="text-2xl font-bold mt-1 {{ $totalMissing >= 1 ? 'text-amber-700' : 'text-slate-800' }}">
                                {{ $totalMissing }} bài
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 p-4 rounded-lg bg-slate-50 border-l-4 border-l-[#990000]">
                        <h4 class="text-xs font-bold text-slate-800 mb-1.5">Lưu ý quy chế học tập:</h4>
                        <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600 font-mono">
                            <li>Học viên có điểm số cuối khóa thấp hơn điểm chuẩn đầu ra của khóa học hoặc không tham gia thi sẽ tính là <strong>Không đạt</strong>.</li>
                            <li>Các thông số về số buổi nghỉ và thiếu bài tập dùng để đánh giá mức độ chuyên cần và không trực tiếp ảnh hưởng tới kết quả đầu ra.</li>
                            <li>Nếu có bất kỳ thắc mắc nào về bảng điểm tổng kết, vui lòng liên hệ trực tiếp Trợ giảng lớp học để được hỗ trợ.</li>
                        </ul>
                    </div>
                </x-card>
            </div>
        </div>
    @endif
</div>
@endsection
