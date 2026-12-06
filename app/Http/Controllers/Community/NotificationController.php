<?php

namespace App\Http\Controllers\Community;

use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Every query is limited to the signed-in user by the model scope. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $show = $request->query('show') === 'archived' ? NotificationStatus::Archived : null;
        $query = Notification::query();
        $show ? $query->where('status', $show->value) : $query->where('status', '!=', NotificationStatus::Archived->value);

        return view('community.notifications', [
            'items' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'unread' => Notification::query()->where('status', NotificationStatus::Unread->value)->count(),
            'archived' => $show !== null,
        ]);
    }

    public function read(string $notification): RedirectResponse
    {
        Notification::query()->where('status', NotificationStatus::Unread->value)->findOrFail($notification)->forceFill(['status' => NotificationStatus::Read, 'read_at' => now()])->save();

        return back();
    }

    public function readAll(): RedirectResponse
    {
        Notification::query()->where('status', NotificationStatus::Unread->value)->update(['status' => NotificationStatus::Read->value, 'read_at' => now()]);

        return back()->with('status', __('community.all_read'));
    }

    public function archive(string $notification): RedirectResponse
    {
        Notification::query()->where('status', '!=', NotificationStatus::Archived->value)->findOrFail($notification)->forceFill(['status' => NotificationStatus::Archived])->save();

        return back();
    }
}
