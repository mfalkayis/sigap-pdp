<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Menandai satu notifikasi sebagai sudah dibaca & mengarahkan ke insiden terkait (UC-19).
     */
    public function markRead(Request $request, int $id): RedirectResponse
    {
        $notification = SystemNotification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->incident_id) {
            return redirect()->route('incidents.show', $notification->incident_id);
        }

        if ($request->user()->isDpo()) {
            return redirect()->route('billing.index');
        }

        return back();
    }

    /**
     * Menandai seluruh notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        SystemNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications have been marked as read.');
    }
}
