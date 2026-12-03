@extends('layouts.app')

@section('title', 'Thông báo')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Thông báo</h2>
        <p class="text-sm text-slate-500">Theo dõi các cập nhật mới nhất trong lớp học của bạn.</p>
    </div>

    <form method="POST" action="{{ route('notifications.read_all') }}">
        @csrf
        @method('PATCH')
        <x-button type="submit" variant="outline" size="sm">
            Đánh dấu tất cả đã đọc
        </x-button>
    </form>
</div>

<x-card :padding="false">
    <div class="divide-y divide-slate-100">
        @forelse($notifications as $recipient)
            @php($notification = $recipient->notification)
            <div class="p-5 {{ $recipient->is_read ? 'bg-white' : 'bg-amber-50/40' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            @unless($recipient->is_read)
                                <x-badge variant="danger">Mới</x-badge>
                            @endunless
                            <h3 class="text-sm font-bold text-slate-800">{{ $notification->title }}</h3>
                        </div>
                        <p class="text-sm text-slate-600 mb-2">{{ $notification->content }}</p>
                        <div class="text-xs text-slate-500">
                            Người gửi:
                            {{ str_starts_with((string) $notification->type, 'attendance_warning') || str_starts_with((string) $notification->type, 'missing_assignment_warning') || $notification->type === 'grade_updated' || $notification->type === 'summary_approved' ? 'Hệ thống' : ($notification->sender?->name ?? 'Hệ thống') }}
                            <span class="mx-1.5">•</span>
                            {{ optional($notification->sent_at ?? $notification->created_at)->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    @unless($recipient->is_read)
                        <form method="POST" action="{{ route('notifications.read', $recipient) }}" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="outline-primary" size="xs">Đã đọc</x-button>
                        </form>
                    @endunless
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-slate-500">
                Chưa có thông báo nào.
            </div>
        @endforelse
    </div>
</x-card>

<div class="mt-4">
    {{ $notifications->links() }}
</div>
@endsection
