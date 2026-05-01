<?php

namespace App\Http\Controllers\Ticket;

use App\Models\User;
use App\Models\Ticket;
use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class TicketController extends Controller
{
    /**
     * POST /api/tickets
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $actor = $request->user();

        $payload = [
            'ticket_id' => $this->generateTicketId(),
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'open',
        ];

        if ($actor instanceof User) {
            $payload['role'] = 'user';
            $payload['user_id'] = $actor->id;
            $payload['partner_id'] = null;
        } elseif ($actor instanceof Partner) {
            $payload['role'] = 'partner';
            $payload['partner_id'] = $actor->id;
            $payload['user_id'] = null;
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized actor type',
            ], 401);
        }

        $ticket = Ticket::create($payload);

        return response()->json([
            'success' => true,
            'message' => 'Ticket created successfully',
            'data' => $this->formatTicket($ticket),
        ], 201);
    }

    /**
     * GET /api/tickets
     */
    public function index(Request $request)
    {
        $actor = $request->user();
        $query = Ticket::query()->orderByDesc('id');

        if ($actor instanceof User) {
            $query->where('user_id', $actor->id)->where('role', 'user');
        } elseif ($actor instanceof Partner) {
            $query->where('partner_id', $actor->id)->where('role', 'partner');
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized actor type',
            ], 401);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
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

    private function generateTicketId(): string
    {
        do {
            $ticketId = 'TCKT-' . random_int(1000, 9999);
        } while (Ticket::where('ticket_id', $ticketId)->exists());

        return $ticketId;
    }
}
