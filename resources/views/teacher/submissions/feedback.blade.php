@extends('layouts.app')

@section('title', 'Phản hồi học viên')

@section('content')
<div class="space-y-4">
    <div>
        <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id])" variant="outline" size="sm">
            ← Quay lại danh sách bài nộp
        </x-button>
    </div>

    <x-card :padding="false">
        <div class="bg-[#990000] text-white px-6 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="font-bold text-sm">
                HỘP THOẠI ĐANG CHAT VỚI: <span class="text-amber-300 uppercase">{{ $submission->user->name }}</span>
            </div>
            <x-badge variant="secondary">Mã HV: {{ $submission->user->id }}</x-badge>
        </div>

        <div class="px-6 py-3 bg-white border-b border-slate-200 text-sm text-slate-600">
            Bài tập: <strong class="text-slate-800">{{ $distribution->assignment->title }}</strong>
            | Điểm số hiện tại: <strong class="text-sky-700">{{ $submission->total_grade ?? 'Chưa chấm' }}</strong>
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
                    Chưa có lịch sử hội thoại nào cho bài nộp này.
                </div>
            @endforelse
        </div>

        <div class="p-4 bg-white border-t border-slate-200">
            <form action="{{ route('teacher.submissions.feedback.send', [$class->id, $submission->id]) }}" method="POST" class="flex items-end gap-3">
                @csrf
                <div class="flex-1">
                    <x-form-input
                        name="content"
                        type="textarea"
                        rows="2"
                        placeholder="Nhập câu trả lời, nhận xét giải thích hoặc hướng dẫn bổ sung cho học viên..."
                        :required="true"
                    />
                </div>
                <x-button type="submit" variant="primary">Trả lời</x-button>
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
