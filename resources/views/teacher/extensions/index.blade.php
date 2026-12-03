@extends('layouts.app')
{{-- [M3 - Người 3] 2.1.18 Yêu cầu gia hạn nộp bài của lớp: 3 tab, duyệt (chốt hạn mới) / từ chối (nhập lý do) --}}

@section('title', 'Yêu cầu gia hạn')

@section('content')
<div class="space-y-5">
    <h2 class="text-lg font-bold text-slate-800">YÊU CẦU GIA HẠN - {{ $class->class_name }}</h2>

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach (['Chờ duyệt', 'Đã duyệt', 'Từ chối'] as $name)
            <x-button href="?tab={{ urlencode($name) }}" :variant="$tab === $name ? 'primary' : 'outline'" size="sm">
                {{ $name }}
            </x-button>
        @endforeach
    </div>

    <x-table :headers="[
        ['label' => 'Học viên', 'class' => 'text-left'],
        ['label' => 'Bài tập', 'class' => 'text-left'],
        ['label' => 'Hạn xin', 'class' => 'text-center'],
        ['label' => 'Lý do', 'class' => 'text-left'],
        ['label' => 'Minh chứng', 'class' => 'text-center'],
        ['label' => 'Ngày gửi', 'class' => 'text-center'],
        ['label' => 'Xử lý / Kết quả', 'class' => 'text-left'],
    ]">
        @forelse ($extensions as $ext)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium text-slate-800">{{ $ext->student->name }}</td>
                <td class="px-4 py-3">{{ $ext->distribution->assignment->title }}</td>
                <td class="px-4 py-3 text-center">{{ $ext->desired_deadline->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 max-w-xs whitespace-normal">{{ $ext->reason }}</td>
                <td class="px-4 py-3 text-center">
                    @if ($ext->evidence_path)
                        <a href="{{ route('files.extension-evidence', $ext) }}" class="text-sky-600 hover:underline font-semibold">Xem</a>
                    @else
                        —
                    @endif
                </td>
                <td class="px-4 py-3 text-center">{{ $ext->requested_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 space-y-2">
                    @if ($tab === 'Chờ duyệt')
                        <form method="POST" action="{{ route('teacher.classes.extensions.approve', [$class, $ext]) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="datetime-local" name="approved_deadline"
                                value="{{ $ext->desired_deadline->format('Y-m-d\TH:i') }}"
                                class="rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-[#990000] focus:ring-[#990000]">
                            <x-button type="submit" variant="success" size="xs">Duyệt</x-button>
                        </form>
                        <form method="POST" action="{{ route('teacher.classes.extensions.reject', [$class, $ext]) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="reject_reason" placeholder="Lý do từ chối" required
                                class="rounded-md border border-slate-300 px-2 py-1 text-xs focus:border-[#990000] focus:ring-[#990000]">
                            <x-button type="submit" variant="outline-danger" size="xs">Từ chối</x-button>
                        </form>
                    @elseif ($tab === 'Đã duyệt')
                        <span class="text-emerald-700 font-medium">Hạn mới: {{ $ext->approved_deadline->format('d/m/Y H:i') }}</span>
                    @else
                        <span class="text-red-700">{{ $ext->reject_reason }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-slate-500">Không có yêu cầu.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $extensions->withQueryString()->links() }}
    </div>
</div>
@endsection
