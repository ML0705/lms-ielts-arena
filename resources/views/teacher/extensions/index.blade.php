@extends('layouts.app')
{{-- [M3 - Người 3] 2.1.18 Yêu cầu gia hạn nộp bài của lớp: 3 tab, popup duyệt (chốt hạn mới) / từ chối (nhập lý do) --}}

@section('title', 'Yêu cầu gia hạn')

@section('content')
@php
    $reopenExtId = old('_modal_extension_id') ? (int) old('_modal_extension_id') : null;
    $reopenType = old('_modal_type');
    $reopenExt = $reopenExtId ? $extensions->getCollection()->firstWhere('id', $reopenExtId) : null;

    $makePayload = function ($ext) use ($class, $currentDeadlines) {
        $currentDeadline = $currentDeadlines[$ext->id] ?? $ext->distribution->close_time;
        $evidenceExt = $ext->evidence_path ? strtolower(pathinfo($ext->evidence_path, PATHINFO_EXTENSION)) : null;
        $evidenceUrl = $ext->evidence_path ? route('files.extension-evidence', $ext) : null;

        return [
            'id' => $ext->id,
            'actionApprove' => route('teacher.classes.extensions.approve', [$class, $ext]),
            'actionReject' => route('teacher.classes.extensions.reject', [$class, $ext]),
            'studentCode' => (string) ($ext->student->code ?? $ext->student->id),
            'studentName' => $ext->student->name,
            'assignmentTitle' => $ext->distribution->assignment->title,
            'currentDeadlineDisplay' => $currentDeadline ? $currentDeadline->format('d/m/Y H:i') : '—',
            'desiredDeadlineValue' => $ext->desired_deadline->format('Y-m-d\TH:i'),
            'desiredDeadlineDisplay' => $ext->desired_deadline->format('d/m/Y H:i'),
            'classEndDateDisplay' => $class->end_date ? $class->end_date->format('d/m/Y') : null,
            'evidenceUrl' => $evidenceUrl,
            'evidenceDownloadUrl' => $evidenceUrl ? $evidenceUrl . '?download=1' : null,
            'evidenceIsPdf' => $evidenceExt === 'pdf',
        ];
    };

    $reopenPayload = $reopenExt ? $makePayload($reopenExt) : null;
@endphp

<div
    class="space-y-5"
    x-data="{
        approveOpen: @js($reopenType === 'approve' && $reopenPayload !== null),
        rejectOpen: @js($reopenType === 'reject' && $reopenPayload !== null),
        evidenceOpen: false,
        active: @js($reopenPayload),
        approvedDeadline: @js(old('approved_deadline', $reopenPayload['desiredDeadlineValue'] ?? '')),
        rejectReason: @js(old('reject_reason', '')),
        approveError: @js($errors->first('approved_deadline')),
        rejectError: @js($errors->first('reject_reason')),
        openApprove(item) {
            this.active = item;
            this.approvedDeadline = item.desiredDeadlineValue;
            this.approveError = '';
            this.rejectOpen = false;
            this.evidenceOpen = false;
            this.approveOpen = true;
        },
        openReject(item) {
            this.active = item;
            this.rejectReason = '';
            this.rejectError = '';
            this.approveOpen = false;
            this.evidenceOpen = false;
            this.rejectOpen = true;
        },
        openEvidence(item) {
            this.active = item;
            this.approveOpen = false;
            this.rejectOpen = false;
            this.evidenceOpen = true;
        }
    }"
    x-on:keydown.escape.window="approveOpen = false; rejectOpen = false; evidenceOpen = false"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-slate-800">YÊU CẦU GIA HẠN - {{ $class->class_name }}</h2>
        <x-button :href="route('teacher.classes.show', $class)" variant="outline" size="sm">← Thông tin lớp</x-button>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach (['Chờ duyệt', 'Đã duyệt', 'Từ chối'] as $name)
            <x-button href="?tab={{ urlencode($name) }}" :variant="$tab === $name ? 'primary' : 'outline'" size="sm">
                {{ $name }} ({{ $counts[$name] ?? 0 }})
            </x-button>
        @endforeach
    </div>

    @php
        $headers = [
            ['label' => 'Mã học viên', 'class' => 'text-center'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Tên bài tập', 'class' => 'text-left'],
            ['label' => 'Hạn nộp hiện tại', 'class' => 'text-center'],
            ['label' => 'Hạn xin gia hạn', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'File minh chứng', 'class' => 'text-center'],
            ['label' => 'Ngày gửi', 'class' => 'text-center'],
            ['label' => $tab === 'Chờ duyệt' ? 'Hành động' : 'Kết quả', 'class' => 'text-center'],
        ];
    @endphp

    <x-table :headers="$headers">
        @forelse ($extensions as $ext)
            @php
                $payload = $makePayload($ext);
                $currentDeadline = $currentDeadlines[$ext->id] ?? $ext->distribution->close_time;
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-medium text-slate-600">{{ $ext->student->code ?? $ext->student->id }}</td>
                <td class="px-4 py-3 font-medium text-slate-800">{{ $ext->student->name }}</td>
                <td class="px-4 py-3">{{ $ext->distribution->assignment->title }}</td>
                <td class="px-4 py-3 text-center text-xs text-slate-600">{{ $currentDeadline ? $currentDeadline->format('d/m/Y H:i') : '—' }}</td>
                <td class="px-4 py-3 text-center text-xs font-semibold text-slate-800">{{ $ext->desired_deadline->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 max-w-xs whitespace-normal">{{ $ext->reason }}</td>
                <td class="px-4 py-3 text-center">
                    @if ($ext->evidence_path)
                        <x-button
                            type="button"
                            variant="outline"
                            size="xs"
                            @click="openEvidence({{ \Illuminate\Support\Js::from($payload) }})"
                        >
                            Xem
                        </x-button>
                    @else
                        —
                    @endif
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-600">{{ $ext->requested_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 text-center">
                    @if ($tab === 'Chờ duyệt')
                        <div class="inline-flex items-center justify-center gap-2">
                            <x-button
                                type="button"
                                variant="success"
                                size="xs"
                                @click="openApprove({{ \Illuminate\Support\Js::from($payload) }})"
                            >
                                Duyệt
                            </x-button>
                            <x-button
                                type="button"
                                variant="outline-danger"
                                size="xs"
                                @click="openReject({{ \Illuminate\Support\Js::from($payload) }})"
                            >
                                Từ chối
                            </x-button>
                        </div>
                    @elseif ($tab === 'Đã duyệt')
                        <div class="text-left text-xs space-y-0.5">
                            <div class="text-emerald-700 font-semibold">
                                Hạn nộp mới: {{ $ext->approved_deadline->format('d/m/Y H:i') }}
                            </div>
                            @if ($ext->processed_at)
                                <div class="text-slate-500">Duyệt lúc: {{ $ext->processed_at->format('d/m/Y H:i') }}</div>
                            @endif
                        </div>
                    @else
                        <div class="text-left text-xs space-y-0.5 max-w-xs whitespace-normal">
                            <div class="text-red-700 font-medium">{{ $ext->reject_reason }}</div>
                            @if ($ext->processed_at)
                                <div class="text-slate-500">Từ chối lúc: {{ $ext->processed_at->format('d/m/Y H:i') }}</div>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-8 text-center text-slate-500">Không có yêu cầu.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $extensions->withQueryString()->links() }}
    </div>

    {{-- Popup Duyệt gia hạn (2.1.18 HĐ13 - HĐ15) --}}
    <div
        x-show="approveOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="approveOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Duyệt yêu cầu gia hạn</h3>
                <button type="button" @click="approveOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Đóng">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form :action="active ? active.actionApprove : ''" method="POST">
                @csrf
                <input type="hidden" name="_modal_extension_id" :value="active ? active.id : ''">
                <input type="hidden" name="_modal_type" value="approve">

                <div class="px-6 py-5 space-y-4 text-sm text-slate-600">
                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 space-y-1 text-xs">
                        <div><strong>Học viên:</strong> <span x-text="active?.studentName"></span> (<span x-text="active?.studentCode"></span>)</div>
                        <div><strong>Bài tập:</strong> <span x-text="active?.assignmentTitle"></span></div>
                        <div><strong>Hạn nộp hiện tại:</strong> <span x-text="active?.currentDeadlineDisplay"></span></div>
                        <div><strong>Hạn học viên xin:</strong> <span x-text="active?.desiredDeadlineDisplay"></span></div>
                        <template x-if="active?.classEndDateDisplay">
                            <div><strong>Ngày kết thúc lớp:</strong> <span x-text="active?.classEndDateDisplay"></span></div>
                        </template>
                    </div>

                    <div>
                        <label for="approve_deadline_input" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Hạn nộp mới <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="approve_deadline_input"
                            type="datetime-local"
                            name="approved_deadline"
                            x-model="approvedDeadline"
                            required
                            class="w-full rounded-lg border text-sm shadow-sm px-3 py-2 focus:outline-none focus:ring-2"
                            :class="approveError ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-200' : 'border-slate-300 text-slate-800 focus:border-[#C8102E] focus:ring-red-100'"
                        >
                        <p class="mt-1 text-xs text-slate-500">Hạn mới phải sau hạn nộp hiện tại, sau thời điểm hiện tại và không sau ngày kết thúc lớp.</p>
                        <p x-show="approveError" x-text="approveError" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-button type="button" variant="outline" size="sm" @click="approveOpen = false">Hủy</x-button>
                    <x-button type="submit" variant="success" size="sm">Đồng ý</x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Popup Từ chối gia hạn (2.1.18 HĐ16 - HĐ18) --}}
    <div
        x-show="rejectOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="rejectOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Từ chối yêu cầu gia hạn</h3>
                <button type="button" @click="rejectOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Đóng">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form :action="active ? active.actionReject : ''" method="POST">
                @csrf
                <input type="hidden" name="_modal_extension_id" :value="active ? active.id : ''">
                <input type="hidden" name="_modal_type" value="reject">

                <div class="px-6 py-5 space-y-4 text-sm text-slate-600">
                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 space-y-1 text-xs">
                        <div><strong>Học viên:</strong> <span x-text="active?.studentName"></span> (<span x-text="active?.studentCode"></span>)</div>
                        <div><strong>Bài tập:</strong> <span x-text="active?.assignmentTitle"></span></div>
                        <div><strong>Hạn nộp hiện tại:</strong> <span x-text="active?.currentDeadlineDisplay"></span></div>
                    </div>

                    <div>
                        <label for="reject_reason_input" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lý do từ chối <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            id="reject_reason_input"
                            name="reject_reason"
                            rows="3"
                            x-model="rejectReason"
                            required
                            placeholder="Nhập lý do từ chối yêu cầu gia hạn..."
                            class="w-full rounded-lg border text-sm shadow-sm px-3 py-2 focus:outline-none focus:ring-2"
                            :class="rejectError ? 'border-red-500 text-red-900 focus:border-red-500 focus:ring-red-200' : 'border-slate-300 text-slate-800 focus:border-[#C8102E] focus:ring-red-100'"
                        ></textarea>
                        <p x-show="rejectError" x-text="rejectError" class="mt-1 text-xs font-medium text-red-600"></p>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-button type="button" variant="outline" size="sm" @click="rejectOpen = false">Hủy</x-button>
                    <x-button type="submit" variant="danger" size="sm">Xác nhận từ chối</x-button>
                </div>
            </form>
        </div>
    </div>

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
                        <span x-text="active?.studentName"></span> • <span x-text="active?.assignmentTitle"></span>
                    </p>
                </div>
                <button type="button" @click="evidenceOpen = false" class="text-slate-400 hover:text-slate-600" aria-label="Đóng">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-4 bg-slate-100 flex items-center justify-center flex-1" style="min-height: 240px; overflow: auto;">
                <template x-if="evidenceOpen && active?.evidenceUrl && active?.evidenceIsPdf">
                    <iframe
                        :src="active.evidenceUrl"
                        class="rounded-lg border border-slate-200 bg-white"
                        style="width: 100%; height: 65vh;"
                    ></iframe>
                </template>
                <template x-if="evidenceOpen && active?.evidenceUrl && !active?.evidenceIsPdf">
                    <img
                        :src="active.evidenceUrl"
                        alt="File minh chứng"
                        class="rounded-lg border border-slate-200 bg-white"
                        style="max-height: 65vh; max-width: 100%; width: auto; height: auto; object-fit: contain; display: block; margin: 0 auto;"
                    >
                </template>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2 shrink-0">
                <a
                    :href="active?.evidenceUrl || '#'"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Mở tab mới
                </a>
                <a
                    :href="active?.evidenceDownloadUrl || '#'"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Tải xuống
                </a>
                <x-button type="button" variant="primary" size="sm" @click="evidenceOpen = false">Đóng</x-button>
            </div>
        </div>
    </div>
</div>
@endsection
