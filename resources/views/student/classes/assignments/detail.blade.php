@extends('layouts.app')

@section('title', 'Không gian bài tập')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('student.classes.show', $class->id)" variant="outline" size="sm">
            ← Quay lại danh sách bài tập
        </x-button>
        <span class="text-xs text-slate-500 font-medium">Workspace học viên</span>
    </div>

    <x-card :accent="true">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-7">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Tên bài tập / Đề thi</div>
                <h2 class="text-xl font-bold text-slate-800 mt-1 mb-2">{{ $distribution->assignment->title }}</h2>
                <p class="text-sm text-slate-500">
                    Học viên thực hiện: <strong class="text-slate-800">{{ Auth::user()->name }}</strong>
                </p>
            </div>
            <div class="md:col-span-5 md:border-l md:border-slate-200 md:pl-6">
                <ul class="space-y-1.5 text-sm text-slate-600">
                    <li>Thời gian làm bài: <strong class="text-slate-800">{{ $distribution->duration_minutes ? $distribution->duration_minutes . ' phút' : 'Không giới hạn' }}</strong></li>
                    <li>Thời gian mở: <strong class="text-slate-800">{{ $distribution->open_time ? $distribution->open_time->format('H:i - d/m/Y') : 'Bất cứ lúc nào' }}</strong></li>
                    <li>
                        Hạn nộp hiện tại:
                        <strong class="text-slate-800">{{ $studentDeadline ? $studentDeadline->format('H:i - d/m/Y') : 'Không đóng' }}</strong>
                        @if($distribution->close_time && $studentDeadline && $studentDeadline->gt($distribution->close_time))
                            <x-badge variant="info" class="ml-1">Đã gia hạn</x-badge>
                        @endif
                    </li>
                    <li>
                        Giới hạn số lần làm:
                        <strong class="text-slate-800">
                            {{ $submissions->count() }} / {{ $distribution->max_attempts ? $distribution->max_attempts . ' lượt' : 'Không giới hạn' }}
                        </strong>
                    </li>
                </ul>

                @if($canRequestExtension)
                    <div class="mt-3">
                        <x-button :href="route('student.classes.extensions.create', [$class->id, $distribution->id])" variant="outline-warning" size="sm">
                            Xin gia hạn
                        </x-button>
                    </div>
                @endif
            </div>
        </div>
    </x-card>

    <x-card title="LỊCH SỬ CÁC LẦN NỘP BÀI" :padding="false">
        <x-table :headers="[
            ['label' => 'Lần làm', 'class' => 'text-center w-20'],
            ['label' => 'Ngày giờ nộp bài', 'class' => 'text-center'],
            ['label' => 'Listening', 'class' => 'text-center'],
            ['label' => 'Reading', 'class' => 'text-center'],
            ['label' => 'Writing', 'class' => 'text-center'],
            ['label' => 'Speaking', 'class' => 'text-center'],
            ['label' => 'Overall Score', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
            ['label' => 'Chi tiết', 'class' => 'text-center'],
        ]">
            @forelse($submissions as $sub)
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-3 text-center font-bold text-slate-800">{{ $sub->attempt_number }}</td>
                    <td class="px-3 py-3 text-center text-xs text-slate-500">
                        <div>{{ $sub->submission_time ? $sub->submission_time->format('H:i:s d/m/Y') : $sub->created_at->format('H:i:s d/m/Y') }}</div>
                        @if($sub->submit_method)
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $sub->submit_method }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->listening_grade !== null ? number_format($sub->listening_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->reading_grade !== null ? number_format($sub->reading_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->writing_grade !== null ? number_format($sub->writing_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->speaking_grade !== null ? number_format($sub->speaking_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-sky-50 font-bold text-sky-700">
                        {{ $sub->total_grade !== null ? number_format($sub->total_grade, 1) : '---' }}
                    </td>
                    <td class="px-3 py-3 text-center">
                        @if(in_array($sub->status, ['graded', 'Đã chấm'], true))
                            <x-badge status="graded">Đã chấm điểm</x-badge>
                        @else
                            <x-badge status="submitted">Chờ chấm điểm</x-badge>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-center">
                        @if($canRevealAnswers)
                            <x-button :href="route('student.classes.assignments.submissions.show', [$class->id, $distribution->id, $sub->id])" variant="outline-primary" size="xs">
                                Xem chi tiết
                            </x-button>
                        @else
                            <x-button variant="secondary" size="xs" disabled>Chỉ xem được khi hết hạn</x-button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-8 text-center text-slate-500">Bạn chưa thực hiện lượt làm bài nào cho bài tập này.</td>
                </tr>
            @endforelse
        </x-table>
    </x-card>

    <x-card class="bg-slate-50 text-center">
        @if($buttonState['status'] === 'disabled')
            <p class="text-sm font-medium text-red-600">
                {{ $buttonState['disabled_message'] ?? 'Bạn không đủ điều kiện thực hiện làm bài: Điều kiện thời gian hoặc giới hạn lượt.' }}
            </p>
        @else
            <p class="text-sm font-medium text-emerald-600 mb-3">
                Bạn đủ điều kiện thực hiện làm bài. Vui lòng bấm nút bên dưới để bắt đầu.
            </p>
            <x-button :href="$buttonState['link']" variant="primary" size="lg">
                {{ $buttonState['text'] }}
            </x-button>
        @endif
    </x-card>

    @if($extensions->isNotEmpty())
        <div
            x-data="{
                evidenceOpen: false,
                activeEvidence: null,
                openEvidence(item) {
                    this.activeEvidence = item;
                    this.evidenceOpen = true;
                }
            }"
            x-on:keydown.escape.window="evidenceOpen = false"
        >
            <x-card title="YÊU CẦU GIA HẠN CỦA BẠN" :padding="false">
                <x-table :headers="[
                    ['label' => 'Ngày gửi', 'class' => 'text-center'],
                    ['label' => 'Hạn xin gia hạn', 'class' => 'text-center'],
                    ['label' => 'Lý do', 'class' => 'text-left'],
                    ['label' => 'Minh chứng', 'class' => 'text-center'],
                    ['label' => 'Trạng thái', 'class' => 'text-center'],
                    ['label' => 'Kết quả', 'class' => 'text-left'],
                ]">
                    @foreach($extensions as $ext)
                        @php
                            $evidenceExt = $ext->evidence_path ? strtolower(pathinfo($ext->evidence_path, PATHINFO_EXTENSION)) : null;
                            $evidenceUrl = $ext->evidence_path ? route('files.extension-evidence', $ext) : null;
                            $evidencePayload = $evidenceUrl ? [
                                'assignmentTitle' => $distribution->assignment->title,
                                'requestedAtDisplay' => $ext->requested_at->format('d/m/Y H:i'),
                                'evidenceUrl' => $evidenceUrl,
                                'evidenceDownloadUrl' => $evidenceUrl . '?download=1',
                                'evidenceIsPdf' => $evidenceExt === 'pdf',
                            ] : null;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 text-center text-xs text-slate-600">{{ $ext->requested_at->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-3 text-center text-xs font-semibold text-slate-800">{{ $ext->desired_deadline->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-3 max-w-xs whitespace-normal text-sm">{{ $ext->reason }}</td>
                            <td class="px-3 py-3 text-center">
                                @if($evidencePayload)
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        size="xs"
                                        @click="openEvidence({{ \Illuminate\Support\Js::from($evidencePayload) }})"
                                    >
                                        Xem
                                    </x-button>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center">
                                <x-badge :status="$ext->status" />
                            </td>
                            <td class="px-3 py-3 text-xs">
                                @if($ext->status === \App\Models\AssignmentExtension::APPROVED)
                                    <span class="text-emerald-700 font-semibold">Hạn mới: {{ $ext->approved_deadline?->format('d/m/Y H:i') }}</span>
                                @elseif($ext->status === \App\Models\AssignmentExtension::REJECTED)
                                    <span class="text-red-700">{{ $ext->reject_reason }}</span>
                                @else
                                    <span class="text-slate-500">Đang chờ giáo viên xử lý</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>

            {{-- Popup Xem trực tiếp file minh chứng --}}
            <div
                x-show="evidenceOpen"
                x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
                style="display: none;"
                role="dialog"
                aria-modal="true"
            >
                <div
                    @click.outside="evidenceOpen = false"
                    class="w-full bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left flex flex-col"
                    style="max-width: 56rem; max-height: 90vh;"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-slate-800">File minh chứng gia hạn</h3>
                            <p class="text-xs text-slate-500 truncate">
                                <span x-text="activeEvidence?.assignmentTitle"></span> • Gửi lúc <span x-text="activeEvidence?.requestedAtDisplay"></span>
                            </p>
                        </div>
                        <button type="button" @click="evidenceOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Đóng">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="p-4 bg-slate-100 flex items-center justify-center flex-1" style="min-height: 240px; overflow: auto;">
                        <template x-if="evidenceOpen && activeEvidence?.evidenceUrl && activeEvidence?.evidenceIsPdf">
                            <iframe
                                :src="activeEvidence.evidenceUrl"
                                class="rounded-lg border border-slate-200 bg-white"
                                style="width: 100%; height: 65vh;"
                            ></iframe>
                        </template>
                        <template x-if="evidenceOpen && activeEvidence?.evidenceUrl && !activeEvidence?.evidenceIsPdf">
                            <img
                                :src="activeEvidence.evidenceUrl"
                                alt="File minh chứng"
                                class="rounded-lg border border-slate-200 bg-white"
                                style="max-height: 65vh; max-width: 100%; width: auto; height: auto; object-fit: contain; display: block; margin: 0 auto;"
                            >
                        </template>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2 shrink-0">
                        <a
                            :href="activeEvidence?.evidenceUrl || '#'"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                        >
                            Mở tab mới
                        </a>
                        <a
                            :href="activeEvidence?.evidenceDownloadUrl || '#'"
                            class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                        >
                            Tải xuống
                        </a>
                        <x-button type="button" variant="primary" size="sm" @click="evidenceOpen = false">Đóng</x-button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
