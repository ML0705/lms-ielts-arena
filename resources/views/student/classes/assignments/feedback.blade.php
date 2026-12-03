@extends('layouts.app')

@section('title', 'Trao đổi phản hồi bài làm')

@section('content')
<div class="space-y-4">
    <div>
        <x-button :href="route('student.classes.assignments.submissions.show', [$class->id, $distribution->id, $submission->id])" variant="outline" size="sm">
            ← Quay lại chi tiết bài làm
        </x-button>
    </div>

    <x-card :padding="false">
        <div class="bg-[#990000] text-white px-6 py-4 font-bold text-sm">
            KHUNG TRAO ĐỔI VỚI GIẢNG VIÊN - LƯỢT LÀM BÀI #{{ $submission->attempt_number }}
        </div>

        <div class="chat-box p-6 h-96 overflow-y-auto bg-slate-50 space-y-4">
            @forelse($chats as $chat)
                @php $isMe = ($chat->user_id === Auth::id()); @endphp
                <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-lg">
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
            <form action="{{ route('student.classes.assignments.submissions.feedback.send', [$class->id, $distribution->id, $submission->id]) }}" method="POST" class="flex items-end gap-3">
                @csrf
                <div class="flex-1">
                    <x-form-input
                        name="content"
                        type="textarea"
                        rows="2"
                        placeholder="Nhập câu hỏi hoặc nội dung phản hồi về điểm số, đáp án bài tập tại đây..."
                        :required="true"
                    />
                </div>
                <x-button type="submit" variant="primary">Gửi đi</x-button>
            </form>
        </div>
    </x-card>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var chatBox = document.querySelector(".chat-box");
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    });
</script>
@endsection
