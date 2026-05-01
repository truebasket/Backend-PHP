<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminNotification;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminNotificationController extends Controller
{
    /**
     * GET /api/admin/notifications
     */
    public function index(Request $request)
    {
        $admin_id = $request->admin()->id;

        $unreadOnly = $request->input('unread_only', false);
        
        $query = AdminNotification::where('admin_id', $admin_id);

        if ($unreadOnly) {
            $query->where('read', false);
        }

        $notifications = $query->orderByDesc('created_at')
            ->paginate(50, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $notifications->map(fn($n) => [
                'id' => $n->id,
                'message' => $n->message,
                'type' => $n->type,
                'read' => $n->read,
                'created_at' => $n->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $notifications->total(),
                'current_page' => $notifications->currentPage(),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/notifications/{notification_id}/mark-read
     */
    public function markRead($notification_id)
    {
        $notification = AdminNotification::findOrFail($notification_id);
        $notification->update(['read' => true]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $notification->id,
                'read' => true,
            ]
        ], 200);
    }
}
