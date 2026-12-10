<?php

namespace App\Http\Controllers;

use App\Models\NotificationRecipient;
use App\Services\NotificationLinkService;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(private NotificationLinkService $links) {}

    public function index()
    {
        $notifications = NotificationRecipient::query()
            ->where('user_id', Auth::id())
            ->with(['notification.sender'])
            ->latest()
            ->paginate(12);

        $actionLinks = $this->links->resolveMany($notifications->getCollection(), Auth::user());

        return view('notifications.index', compact('notifications', 'actionLinks'));
    }

    public function open(NotificationRecipient $recipient)
    {
        abort_unless((int) $recipient->user_id === (int) Auth::id(), 403);

        if (! $recipient->is_read) {
            $recipient->update(['is_read' => true]);
        }

        $recipient->loadMissing('notification');
        $link = $this->links->resolve($recipient->notification, Auth::user());

        if ($link && ! empty($link['url'])) {
            return redirect()->to($link['url']);
        }

        return redirect()
            ->route('notifications.index')
            ->with('warning', 'Thông báo này không có liên kết hoặc bạn không còn quyền truy cập.');
    }

    public function markAsRead(NotificationRecipient $recipient)
    {
        abort_unless((int) $recipient->user_id === (int) Auth::id(), 403);

        $recipient->update(['is_read' => true]);

        return back()->with('success', 'Đã đánh dấu thông báo là đã đọc.');
    }

    public function markAllAsRead()
    {
        NotificationRecipient::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
