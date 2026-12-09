@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.14 Kết quả bài làm bên trái và Khung chat phản hồi bên phải (HĐ10). --}}

@section('title', 'Xem kết quả và phản hồi')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('student.classes.assignments.submissions.show', [$class->id, $distribution->id, $submission->id])" variant="outline" size="sm">
            ← Quay lại chi tiết bài làm
        </x-button>
        <div class="text-xs font-semibold text-slate-500">
            {{ $distribution->assignment->title }} | Lượt #{{ $submission->attempt_number }}
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Cột trái: Kết quả bài làm --}}
        <div class="lg:col-span-7">
            @include('student.classes.assignments._submission_result_panel')
        </div>

        {{-- Cột phải: Khung chat phản hồi --}}
        <div class="lg:col-span-5 lg:sticky lg:top-20">
            <x-card :padding="false">
                <div class="bg-[#990000] text-white px-5 py-3.5 font-bold text-sm">
                    KHUNG CHAT PHẢN HỒI VỚI GIẢNG VIÊN
                </div>

                <div class="chat-box p-5 h-96 overflow-y-auto bg-slate-50 space-y-4">
                    @forelse($chats as $chat)
                        @php $isMe = ($chat->user_id === Auth::id()); @endphp
                        <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-xs sm:max-w-sm">
                                <div class="text-xs text-slate-500 mb-1 {{ $isMe ? 'text-right' : '' }}">
                                    <strong>{{ $chat->user->name }}</strong> ({{ $chat->user->role === 'teacher' ? 'Giảng viên' : 'Học viên' }})
                                </div>
                                <div class="p-3 rounded-xl shadow-sm text-sm whitespace-pre-wrap {{ $isMe ? 'bg-[#990000] text-white' : 'bg-white text-slate-800 border border-slate-200' }}">{{ $chat->content }}</div>
                                <div class="text-[11px] text-slate-400 mt-1 text-right font-mono">
                                    {{ \Carbon\Carbon::parse($chat->created_at)->format('H:i d/m/Y') }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-sm text-slate-500 py-12">
                            Chưa có cuộc hội thoại nào. Hãy nhập nội dung bên dưới để gửi thắc mắc đến Giảng viên.
                        </div>
                    @endforelse
                </div>

                <div class="p-4 bg-white border-t border-slate-200">
                    @if ($canSendFeedback)
                        <form action="{{ route('student.classes.assignments.submissions.feedback.send', [$class->id, $distribution->id, $submission->id]) }}" method="POST" class="space-y-3">
                            @csrf
                            <x-form-input
                                name="content"
                                type="textarea"
                                rows="3"
                                placeholder="Nhập nội dung phản hồi/thắc mắc về điểm số, đáp án..."
                                :required="true"
                            />
                            <div class="flex justify-end">
                                <x-button type="submit" variant="primary">Gửi</x-button>
                            </div>
                        </form>
                    @else
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            Lớp học đã kết thúc hoặc tài khoản bị khóa: bạn chỉ có quyền xem lịch sử phản hồi.
                        </div>
                    @endif
                </div>
            </x-card>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chatBox = document.querySelector('.chat-box');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
});
</script>
@endpush
@endsection
