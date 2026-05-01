<?php

namespace App\Http\Controllers\Admin;

use App\Models\Ticket;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminTicketController extends Controller
{
    /**
     * GET /api/admin/tickets
     */
    public function index(Request $request)
    {
        $query = Ticket::query()->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('ticket_id', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tickets = $query->paginate(20, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $tickets->map(fn ($ticket) => $this->formatTicket($ticket)),
            'pagination' => [
                'total' => $tickets->total(),
                'current_page' => $tickets->currentPage(),
                'per_page' => $tickets->perPage(),
                'last_page' => $tickets->lastPage(),
            ],
        ], 200);
    }

    /**
     * POST /api/admin/tickets/update-status
     */
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'ticket_id' => 'nullable|string|exists:tickets,ticket_id',
            'id' => 'nullable|integer|exists:tickets,id',
            'status' => 'required|in:open,solved',
        ]);

        if (empty($validated['ticket_id']) && empty($validated['id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Either ticket_id or id is required',
            ], 422);
        }

        $ticket = !empty($validated['id'])
            ? Ticket::findOrFail($validated['id'])
            : Ticket::where('ticket_id', $validated['ticket_id'])->firstOrFail();

        $ticket->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket status updated successfully',
            'data' => $this->formatTicket($ticket),
        ], 200);
    }

    private function formatTicket(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'ticket_id' => $ticket->ticket_id,
            'user_id' => $ticket->user_id,
            'partner_id' => $ticket->partner_id,
            'role' => $ticket->role,
            'subject' => $ticket->subject,
            'description' => $ticket->description,
            'status' => $ticket->status,
            'created_at' => $ticket->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $ticket->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
