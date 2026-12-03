@props([
    'status' => null,
    'variant' => null,
])

@php
    $statusMap = [
        // 6 trạng thái học viên trong lớp (ClassMemberStatus)
        'Đang học'         => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Bảo lưu'          => 'bg-amber-100 text-amber-800 border-amber-200',
        'Đang bảo lưu'     => 'bg-amber-100 text-amber-800 border-amber-200',
        'Hủy'              => 'bg-red-100 text-red-800 border-red-200',
        'Tiếp tục học'     => 'bg-sky-100 text-sky-800 border-sky-200',
        'Hoàn thành'       => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'Không hoàn thành' => 'bg-slate-200 text-slate-700 border-slate-300',

        // Trạng thái lớp / duyệt / chấm bài / tài khoản thường dùng
        'Đang diễn ra'     => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Đang mở'          => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Đã kết thúc'      => 'bg-slate-200 text-slate-700 border-slate-300',
        'active'           => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'inactive'         => 'bg-red-100 text-red-800 border-red-200',
        'Chờ duyệt'        => 'bg-amber-100 text-amber-800 border-amber-200',
        'Đã duyệt'         => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Từ chối'          => 'bg-red-100 text-red-800 border-red-200',
        'graded'           => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'submitted'        => 'bg-amber-100 text-amber-800 border-amber-200',
        'Đạt'              => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Không đạt'        => 'bg-red-100 text-red-800 border-red-200',
        'Đủ'               => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Thiếu'            => 'bg-red-100 text-red-800 border-red-200',
    ];

    $variantMap = [
        'primary'   => 'bg-red-100 text-[#990000] border-red-200',
        'secondary' => 'bg-slate-100 text-slate-700 border-slate-200',
        'success'   => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'warning'   => 'bg-amber-100 text-amber-800 border-amber-200',
        'danger'    => 'bg-red-100 text-red-800 border-red-200',
        'info'      => 'bg-sky-100 text-sky-800 border-sky-200',
        'indigo'    => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'gray'      => 'bg-slate-200 text-slate-700 border-slate-300',
    ];

    $key = $status ?? trim((string) $slot);
    $colorClass = $variant
        ? ($variantMap[$variant] ?? $variantMap['secondary'])
        : ($statusMap[$key] ?? $variantMap['secondary']);
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {$colorClass}",
]) }}>
    {{ trim((string) $slot) !== '' ? $slot : $status }}
</span>
