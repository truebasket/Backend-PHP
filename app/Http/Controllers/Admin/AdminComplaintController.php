<?php

namespace App\Http\Controllers\Admin;

use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminComplaintController extends Controller
{
    /**
     * GET /api/admin/complaints
     */
    public function index(Request $request)
    {
        $query = Complaint::with('user', 'admin_user');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $complaints = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $complaints->map(fn($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'type' => $c->type,
                'status' => $c->status,
                'priority' => $c->priority,
                'user_name' => $c->user?->name,
                'assigned_to' => $c->admin_user?->name,
                'created_at' => $c->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $complaints->total(),
                'current_page' => $complaints->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/complaints/{complaint_id}
     */
    public function show($complaint_id)
    {
        $complaint = Complaint::with('user', 'admin_user', 'messages')->findOrFail($complaint_id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $complaint->id,
                'title' => $complaint->title,
                'description' => $complaint->description,
                'type' => $complaint->type,
                'status' => $complaint->status,
                'priority' => $complaint->priority,
                'user' => [
                    'id' => $complaint->user->id,
                    'name' => $complaint->user->name,
                    'phone' => $complaint->user->phone,
                ],
                'assigned_to' => $complaint->admin_user?->name,
                'refund_amount' => $complaint->refund_amount,
                'messages_count' => $complaint->messages?->count() ?? 0,
                'created_at' => $complaint->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/complaints/{complaint_id}/assign
     */
    public function assign(Request $request, $complaint_id)
    {
        $complaint = Complaint::findOrFail($complaint_id);

        $validated = $request->validate([
            'admin_id' => 'required|exists:admin_users,id',
        ]);

        $complaint->update([
            'admin_user_id' => $validated['admin_id'],
            'status' => 'assigned',
        ]);

        AdminAuditLog::create([
            'admin_user_id' => $request->admin()->id,
            'action' => 'assigned_complaint',
            'target_id' => $complaint->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'complaint_id' => $complaint->id,
                'status' => 'assigned',
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/complaints/{complaint_id}/resolve
     */
    public function resolve(Request $request, $complaint_id)
    {
        $complaint = Complaint::findOrFail($complaint_id);

        $validated = $request->validate([
            'resolution_notes' => 'required|string',
            'refund_amount' => 'nullable|numeric|min:0',
        ]);

        $complaint->update([
            'status' => 'resolved',
            'resolution_notes' => $validated['resolution_notes'],
            'refund_amount' => $validated['refund_amount'] ?? 0,
            'resolved_at' => now(),
        ]);

        AdminAuditLog::create([
            'admin_user_id' => $request->admin()->id,
            'action' => 'resolved_complaint',
            'target_id' => $complaint->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'complaint_id' => $complaint->id,
                'status' => 'resolved',
            ]
        ], 200);
    }

    /**
     * POST /api/admin/complaints/{complaint_id}/messages
     */
    public function addMessage(Request $request, $complaint_id)
    {
        $complaint = Complaint::findOrFail($complaint_id);

        $validated = $request->validate([
            'message' => 'required|string',
        ]);

        $complaintMessage = ComplaintMessage::create([
            'complaint_id' => $complaint_id,
            'admin_user_id' => $request->admin()->id,
            'message' => $validated['message'],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $complaintMessage->id,
                'message' => $complaintMessage->message,
                'created_at' => $complaintMessage->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 201);
    }

    /**
     * GET /api/admin/complaints/{complaint_id}/messages
     */
    public function getMessages($complaint_id)
    {
        $messages = ComplaintMessage::where('complaint_id', $complaint_id)
            ->with('admin_user')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $messages->map(fn($m) => [
                'id' => $m->id,
                'admin_name' => $m->admin_user?->name,
                'message' => $m->message,
                'created_at' => $m->created_at?->format('Y-m-d H:i:s'),
            ])
        ], 200);
    }
}
