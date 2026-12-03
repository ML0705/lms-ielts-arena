@extends('layouts.app')

@section('title', 'Kết quả học tập môn')

@section('content')
<div class="space-y-6">
    <h2 class="text-lg font-bold text-slate-800 uppercase">Phiếu điểm và đánh giá năng lực cá nhân</h2>

    <x-card class="bg-slate-50">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-800 mb-1">Kết luận đánh giá từ Trợ giảng &amp; Giảng viên:</h3>
                <p class="text-sm text-slate-600">Học viên đi học đầy đủ, làm bài tập đầy đủ đúng hạn, tiếp thu bài tốt trên lớp.</p>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold uppercase text-slate-500 mb-1">Trạng thái môn học</div>
                <x-badge variant="success">ĐỦ ĐIỀU KIỆN ĐẠT MÔN</x-badge>
            </div>
        </div>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-20'],
        ['label' => 'Tên Đầu Điểm Thành Phần', 'class' => 'text-left'],
        ['label' => 'Trọng Số (%)', 'class' => 'text-center'],
        ['label' => 'Điểm Số Đạt Được', 'class' => 'text-center'],
        ['label' => 'Ghi Chú Đánh Giá', 'class' => 'text-left'],
    ]">
        <tr>
            <td class="px-4 py-3 text-center">1</td>
            <td class="px-4 py-3 font-semibold text-slate-800">Điểm chuyên cần (Điểm danh)</td>
            <td class="px-4 py-3 text-center text-slate-600">10%</td>
            <td class="px-4 py-3 text-center font-bold">15 / 15 buổi <span class="text-emerald-600 text-xs">(100%)</span></td>
            <td class="px-4 py-3 text-slate-500">Đi học đầy đủ đúng giờ.</td>
        </tr>
        <tr>
            <td class="px-4 py-3 text-center">2</td>
            <td class="px-4 py-3 font-semibold text-slate-800">Điểm kiểm tra giữa kỳ</td>
            <td class="px-4 py-3 text-center text-slate-600">30%</td>
            <td class="px-4 py-3 text-center font-bold text-[#990000]">8.5 / 10</td>
            <td class="px-4 py-3 text-slate-500">Logics xử lý tốt, giao diện tối ưu.</td>
        </tr>
        <tr>
            <td class="px-4 py-3 text-center">3</td>
            <td class="px-4 py-3 font-semibold text-slate-800">Điểm thi bảo vệ cuối kỳ</td>
            <td class="px-4 py-3 text-center text-slate-600">60%</td>
            <td class="px-4 py-3 text-center font-bold text-[#990000]">9.0 / 10</td>
            <td class="px-4 py-3 text-slate-500">Bảo vệ đồ án xuất sắc, trả lời vấn đáp tốt.</td>
        </tr>
        <tr class="bg-slate-50 font-bold border-t-2 border-slate-300">
            <td class="px-4 py-3 text-center">#</td>
            <td class="px-4 py-3 uppercase text-slate-800">ĐIỂM TỔNG KẾT MÔN HỌC</td>
            <td class="px-4 py-3 text-center text-slate-800">100%</td>
            <td class="px-4 py-3 text-center text-emerald-600 text-base">8.8 / 10</td>
            <td class="px-4 py-3 text-emerald-700">Hoàn thành Tốt</td>
        </tr>
    </x-table>
</div>
@endsection
