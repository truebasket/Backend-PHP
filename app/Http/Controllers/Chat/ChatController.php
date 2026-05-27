<?php

namespace App\Http\Controllers\Chat;

use App\Events\SendMessageEvent;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Booking;
use App\Models\User;
use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ChatController extends Controller
{
    /**
     * Create or get an existing chat
     * Supports BOTH user and partner tokens
     *
     * POST /api/chats/create-or-get
     *
     * If User Token:
     * {
     *   "type": "user_admin|user_partner",
     *   "partner_id": 123,  // Required for user_partner
     *   "job_id": 456       // Required for user_partner
     * }
     *
     * If Partner Token:
     * {
     *   "type": "user_partner",
     *   "user_id": 456,     // Required
     *   "job_id": 789       // Required
     * }
     */
    public function createOrGet(Request $request)
    {
        // Detect if authenticated user is User or Partner
        $token = $request->bearerToken();
        $isPartner = false;
        $user = null;
        $partner = null;

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - no token provided'
            ], 401);
        }

        // Try to find as User first
        $user = User::where('api_token', $token)->first();

        // If not a user token, try Partner token
        if (!$user) {
            $partner = Partner::where('api_token', $token)->first();
            $isPartner = true;
        }

        // If neither, return unauthorized
        if (!$user && !$partner) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid token'
            ], 401);
        }

        $validated = $request->validate([
            'type' => 'required|in:user_admin,user_partner',
            'partner_id' => 'nullable|exists:partners,id',
            'user_id' => 'nullable|exists:users,id',
            'job_id' => 'required_if:type,user_partner|exists:bookings,id',
            'admin_id' => 'nullable|exists:admin_users,id',
        ]);

        try {
            if ($validated['type'] === 'user_partner') {
                // User initiates chat with Partner
                if (!$isPartner) {
                    return $this->createOrGetUserPartnerChat($request, $user, $validated);
                }
                // Partner initiates chat with User
                else {
                    return $this->createOrGetPartnerUserChat($request, $partner, $validated);
                }
            } else {
                // user_admin chat (only users can initiate)
                if ($isPartner) {
                    return response()->json([
                        'success' => false,
                        'errors' => ['Partners cannot create admin chats']
                    ], 403);
                }

                $adminId = $validated['admin_id'] ?? 1;

                $chat = Chat::firstOrCreate(
                    [
                        'type' => 'user_admin',
                        'user_id' => $user->id,
                        'admin_id' => $adminId,
                    ]
                );

                return response()->json([
                    'success' => true,
                    'data' => $this->formatChatResponse($chat)
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * User creates/gets chat with Partner
     */
    private function createOrGetUserPartnerChat(Request $request, User $user, array $validated)
    {
        if (!isset($validated['partner_id']) || !isset($validated['job_id'])) {
            return response()->json([
                'success' => false,
                'errors' => ['partner_id and job_id are required for user_partner chat']
            ], 422);
        }

        $booking = Booking::find($validated['job_id']);

        // Check if job belongs to the user
        if ($booking->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'errors' => ['Job does not belong to this user']
            ], 403);
        }

        // Check if job is accepted by the partner
        if ($booking->partner_id !== $validated['partner_id'] || $booking->status !== 'accepted') {
            return response()->json([
                'success' => false,
                'errors' => ['Job must be accepted by the partner before chat']
            ], 400);
        }

        $chat = Chat::firstOrCreate(
            [
                'type' => 'user_partner',
                'user_id' => $user->id,
                'partner_id' => $validated['partner_id'],
                'job_id' => $validated['job_id'],
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $this->formatChatResponse($chat)
        ]);
    }

    /**
     * Partner creates/gets chat with User
     */
    private function createOrGetPartnerUserChat(Request $request, Partner $partner, array $validated)
    {
        if (!isset($validated['user_id']) || !isset($validated['job_id'])) {
            return response()->json([
                'success' => false,
                'errors' => ['user_id and job_id are required for partner_user chat']
            ], 422);
        }

        $booking = Booking::find($validated['job_id']);

        // Check if partner is assigned to this job
        if ($booking->partner_id !== $partner->id) {
            return response()->json([
                'success' => false,
                'errors' => ['You are not assigned to this job']
            ], 403);
        }

        // Check if job belongs to the user
        if ($booking->user_id !== $validated['user_id']) {
            return response()->json([
                'success' => false,
                'errors' => ['User does not own this job']
            ], 403);
        }

        // Check if job is accepted
        if ($booking->status !== 'accepted') {
            return response()->json([
                'success' => false,
                'errors' => ['Job must be in accepted status']
            ], 400);
        }

        $chat = Chat::firstOrCreate(
            [
                'type' => 'user_partner',
                'user_id' => $validated['user_id'],
                'partner_id' => $partner->id,
                'job_id' => $validated['job_id'],
            ]
        );

        return response()->json([
            'success' => true,
            'data' => $this->formatChatResponse($chat)
        ]);
    }

    /**
     * Send a message in a chat
     * 
     * POST /api/chats/{chat_id}/messages
     * {
     *   "message": "Hello!",
     *   "message_type": "text|image",
     *   "file": <file object>  // Required if message_type is image
     * }
     */
    public function sendMessage(Request $request, $chatId)
    {
        $user = $request->user();

        $validated = $request->validate([
            'message' => 'required_if:message_type,text|string|max:5000',
            'message_type' => 'required|in:text,image',
            'file' => 'required_if:message_type,image|image|max:5120', // 5MB
        ]);

        try {
            $chat = Chat::find($chatId);

            if (!$chat) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Chat not found']
                ], 404);
            }

            // Validate user can access this chat
            if ($chat->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Unauthorized access to this chat']
                ], 403);
            }

            // Determine sender type and validate
            $senderType = 'user';
            $senderId = $user->id;

            // Prepare message data
            $messageData = [
                'chat_id' => $chatId,
                'sender_id' => $senderId,
                'sender_type' => $senderType,
                'message_type' => $validated['message_type'],
                'is_read' => false,
            ];

            // Handle file upload for images
            if ($validated['message_type'] === 'image' && $request->hasFile('file')) {
                $file = $request->file('file');
                // Store into public/storage/ — real folder Apache serves directly on cPanel
                $path = $file->store('chats/messages', 'public_storage');
                $messageData['file_path'] = $path;
                $messageData['file_url'] = url('public/storage/' . $path);
                $messageData['message'] = $validated['message'] ?? '[Image]';
            } else {
                $messageData['message'] = $validated['message'];
            }

            // Create and save message
            $message = Message::create($messageData);

            // Broadcast the message in real-time
            broadcast(new SendMessageEvent($message))->toOthers();

            return response()->json([
                'success' => true,
                'data' => $this->formatMessageResponse($message)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get messages for a chat with pagination
     * 
     * GET /api/chats/{chat_id}/messages?page=1&limit=50
     */
    public function getMessages(Request $request, $chatId)
    {
        $user = $request->user();

        $validated = $request->validate([
            'page' => 'integer|min:1|default:1',
            'limit' => 'integer|min:1|max:100|default:50',
        ]);

        try {
            $chat = Chat::find($chatId);

            if (!$chat) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Chat not found']
                ], 404);
            }

            // Validate user can access this chat
            if ($chat->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Unauthorized access to this chat']
                ], 403);
            }

            // Get paginated messages (ordered by newest first)
            $messages = $chat->messages()
                ->orderBy('created_at', 'desc')
                ->paginate($validated['limit'], ['*'], 'page', $validated['page']);

            // Mark unread messages as read (except sender's own messages)
            Message::where('chat_id', $chatId)
                ->where('is_read', false)
                ->whereNot(function ($query) use ($user) {
                    $query->where('sender_id', $user->id)
                          ->where('sender_type', 'user');
                })
                ->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'data' => [
                    'messages' => $messages->items(),
                    'pagination' => [
                        'current_page' => $messages->currentPage(),
                        'last_page' => $messages->lastPage(),
                        'per_page' => $messages->perPage(),
                        'total' => $messages->total(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get all chats for the authenticated user
     * 
     * GET /api/chats?type=user_admin|user_partner&limit=50&page=1
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'type' => 'nullable|in:user_admin,user_partner',
            'page' => 'integer|min:1|default:1',
            'limit' => 'integer|min:1|max:100|default:50',
        ]);

        try {
            $query = Chat::where('user_id', $user->id);

            if ($validated['type'] ?? null) {
                $query->where('type', $validated['type']);
            }

            $chats = $query->orderBy('updated_at', 'desc')
                ->paginate($validated['limit'], ['*'], 'page', $validated['page']);

            // Format chats with unread count and last message
            $formattedChats = $chats->items();
            $formattedChats = array_map(function ($chat) {
                return $this->formatChatWithLastMessage($chat);
            }, $formattedChats);

            return response()->json([
                'success' => true,
                'data' => [
                    'chats' => $formattedChats,
                    'pagination' => [
                        'current_page' => $chats->currentPage(),
                        'last_page' => $chats->lastPage(),
                        'per_page' => $chats->perPage(),
                        'total' => $chats->total(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get unread message count for all chats
     * 
     * GET /api/chats/unread-count
     */
    public function unreadCount(Request $request)
    {
        $user = $request->user();

        try {
            $totalUnread = Message::whereIn('chat_id', function ($query) use ($user) {
                $query->select('id')->from('chats')->where('user_id', $user->id);
            })
                ->where('is_read', false)
                ->whereNot(function ($query) use ($user) {
                    $query->where('sender_id', $user->id)
                          ->where('sender_type', 'user');
                })
                ->count();

            $unreadByChat = Message::whereIn('chat_id', function ($query) use ($user) {
                $query->select('id')->from('chats')->where('user_id', $user->id);
            })
                ->where('is_read', false)
                ->whereNot(function ($query) use ($user) {
                    $query->where('sender_id', $user->id)
                          ->where('sender_type', 'user');
                })
                ->groupBy('chat_id')
                ->selectRaw('chat_id, COUNT(*) as count')
                ->get()
                ->keyBy('chat_id')
                ->map(fn($item) => $item->count)
                ->toArray();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_unread' => $totalUnread,
                    'unread_by_chat' => $unreadByChat,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    // ==================== Helper Methods ====================

    /**
     * Format chat response
     */
    private function formatChatResponse(Chat $chat)
    {
        $otherParticipant = $chat->getOtherParticipant($chat->user_id, 'user');

        return [
            'id' => $chat->id,
            'type' => $chat->type,
            'user_id' => $chat->user_id,
            'partner_id' => $chat->partner_id,
            'admin_id' => $chat->admin_id,
            'job_id' => $chat->job_id,
            'other_participant' => $otherParticipant ? [
                'id' => $otherParticipant->id,
                'name' => $otherParticipant->name,
                'photo' => $otherParticipant->photo_url ?? $otherParticipant->photo_path,
            ] : null,
            'created_at' => $chat->created_at,
            'updated_at' => $chat->updated_at,
        ];
    }

    /**
     * Format message response
     */
    private function formatMessageResponse(Message $message)
    {
        $sender = $message->getSender();

        return [
            'id' => $message->id,
            'chat_id' => $message->chat_id,
            'sender_id' => $message->sender_id,
            'sender_type' => $message->sender_type,
            'sender_name' => $sender?->name,
            'sender_photo' => $sender?->photo_url ?? $sender?->photo_path,
            'message' => $message->message,
            'message_type' => $message->message_type,
            'file_url' => $message->file_url,
            'is_read' => $message->is_read,
            'created_at' => $message->created_at,
        ];
    }

    /**
     * Format chat response with last message
     */
    private function formatChatWithLastMessage(Chat $chat)
    {
        $lastMessage = $chat->messages()->latest('created_at')->first();
        $unreadCount = $chat->unreadCount($chat->user_id, 'user');
        $otherParticipant = $chat->getOtherParticipant($chat->user_id, 'user');

        return [
            'id' => $chat->id,
            'type' => $chat->type,
            'user_id' => $chat->user_id,
            'partner_id' => $chat->partner_id,
            'admin_id' => $chat->admin_id,
            'job_id' => $chat->job_id,
            'other_participant' => $otherParticipant ? [
                'id' => $otherParticipant->id,
                'name' => $otherParticipant->name,
                'photo' => $otherParticipant->photo_url ?? $otherParticipant->photo_path,
            ] : null,
            'last_message' => $lastMessage ? [
                'id' => $lastMessage->id,
                'message' => $lastMessage->message,
                'sender_type' => $lastMessage->sender_type,
                'created_at' => $lastMessage->created_at,
            ] : null,
            'unread_count' => $unreadCount,
            'created_at' => $chat->created_at,
            'updated_at' => $chat->updated_at,
        ];
    }

    // ==================== Partner Methods ====================

    /**
     * Get all chats for the authenticated partner
     * 
     * GET /api/partner/chats?limit=50&page=1
     */
    public function indexForPartner(Request $request)
    {
        $partner = $request->user();

        $validated = $request->validate([
            'page' => 'integer|min:1|default:1',
            'limit' => 'integer|min:1|max:100|default:50',
        ]);

        try {
            $chats = Chat::where('partner_id', $partner->id)
                ->orderBy('updated_at', 'desc')
                ->paginate($validated['limit'], ['*'], 'page', $validated['page']);

            // Format chats with unread count and last message
            $formattedChats = $chats->items();
            $formattedChats = array_map(function ($chat) use ($partner) {
                return $this->formatChatWithLastMessageForPartner($chat, $partner->id);
            }, $formattedChats);

            return response()->json([
                'success' => true,
                'data' => [
                    'chats' => $formattedChats,
                    'pagination' => [
                        'current_page' => $chats->currentPage(),
                        'last_page' => $chats->lastPage(),
                        'per_page' => $chats->perPage(),
                        'total' => $chats->total(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get messages for a chat (Partner version)
     * 
     * GET /api/partner/chats/{chat_id}/messages?page=1&limit=50
     */
    public function getMessagesForPartner(Request $request, $chatId)
    {
        $partner = $request->user();

        $validated = $request->validate([
            'page' => 'integer|min:1|default:1',
            'limit' => 'integer|min:1|max:100|default:50',
        ]);

        try {
            $chat = Chat::find($chatId);

            if (!$chat) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Chat not found']
                ], 404);
            }

            // Validate partner can access this chat
            if ($chat->partner_id !== $partner->id) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Unauthorized access to this chat']
                ], 403);
            }

            // Get paginated messages (ordered by newest first)
            $messages = $chat->messages()
                ->orderBy('created_at', 'desc')
                ->paginate($validated['limit'], ['*'], 'page', $validated['page']);

            // Mark unread messages as read (except sender's own messages)
            Message::where('chat_id', $chatId)
                ->where('is_read', false)
                ->whereNot(function ($query) use ($partner) {
                    $query->where('sender_id', $partner->id)
                          ->where('sender_type', 'partner');
                })
                ->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'data' => [
                    'messages' => $messages->items(),
                    'pagination' => [
                        'current_page' => $messages->currentPage(),
                        'last_page' => $messages->lastPage(),
                        'per_page' => $messages->perPage(),
                        'total' => $messages->total(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Send a message in a chat (Partner version)
     * 
     * POST /api/partner/chats/{chat_id}/messages
     * {
     *   "message": "Hello!",
     *   "message_type": "text|image",
     *   "file": <file object>  // Required if message_type is image
     * }
     */
    public function sendMessageForPartner(Request $request, $chatId)
    {
        $partner = $request->user();

        $validated = $request->validate([
            'message' => 'required_if:message_type,text|string|max:5000',
            'message_type' => 'required|in:text,image',
            'file' => 'required_if:message_type,image|image|max:5120', // 5MB
        ]);

        try {
            $chat = Chat::find($chatId);

            if (!$chat) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Chat not found']
                ], 404);
            }

            // Validate partner can access this chat
            if ($chat->partner_id !== $partner->id) {
                return response()->json([
                    'success' => false,
                    'errors' => ['Unauthorized access to this chat']
                ], 403);
            }

            // Prepare message data
            $messageData = [
                'chat_id' => $chatId,
                'sender_id' => $partner->id,
                'sender_type' => 'partner',
                'message_type' => $validated['message_type'],
                'is_read' => false,
            ];

            // Handle file upload for images
            if ($validated['message_type'] === 'image' && $request->hasFile('file')) {
                $file = $request->file('file');
                // Store into public/storage/ — real folder Apache serves directly on cPanel
                $path = $file->store('chats/messages', 'public_storage');
                $messageData['file_path'] = $path;
                $messageData['file_url'] = url('public/storage/' . $path);
                $messageData['message'] = $validated['message'] ?? '[Image]';
            } else {
                $messageData['message'] = $validated['message'];
            }

            // Create and save message
            $message = Message::create($messageData);

            // Broadcast the message in real-time
            broadcast(new SendMessageEvent($message))->toOthers();

            return response()->json([
                'success' => true,
                'data' => $this->formatMessageResponse($message)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get unread message count for partner
     * 
     * GET /api/partner/chats/unread-count
     */
    public function unreadCountForPartner(Request $request)
    {
        $partner = $request->user();

        try {
            $totalUnread = Message::whereIn('chat_id', function ($query) use ($partner) {
                $query->select('id')->from('chats')->where('partner_id', $partner->id);
            })
                ->where('is_read', false)
                ->whereNot(function ($query) use ($partner) {
                    $query->where('sender_id', $partner->id)
                          ->where('sender_type', 'partner');
                })
                ->count();

            $unreadByChat = Message::whereIn('chat_id', function ($query) use ($partner) {
                $query->select('id')->from('chats')->where('partner_id', $partner->id);
            })
                ->where('is_read', false)
                ->whereNot(function ($query) use ($partner) {
                    $query->where('sender_id', $partner->id)
                          ->where('sender_type', 'partner');
                })
                ->groupBy('chat_id')
                ->selectRaw('chat_id, COUNT(*) as count')
                ->get()
                ->keyBy('chat_id')
                ->map(fn($item) => $item->count)
                ->toArray();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_unread' => $totalUnread,
                    'unread_by_chat' => $unreadByChat,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Format chat response with last message (for partner)
     */
    private function formatChatWithLastMessageForPartner(Chat $chat, $partnerId)
    {
        $lastMessage = $chat->messages()->latest('created_at')->first();
        $unreadCount = $chat->unreadCount($partnerId, 'partner');
        $otherParticipant = $chat->getOtherParticipant($partnerId, 'partner');

        return [
            'id' => $chat->id,
            'type' => $chat->type,
            'user_id' => $chat->user_id,
            'partner_id' => $chat->partner_id,
            'admin_id' => $chat->admin_id,
            'job_id' => $chat->job_id,
            'other_participant' => $otherParticipant ? [
                'id' => $otherParticipant->id,
                'name' => $otherParticipant->name,
                'photo' => $otherParticipant->photo_url ?? $otherParticipant->photo_path,
            ] : null,
            'last_message' => $lastMessage ? [
                'id' => $lastMessage->id,
                'message' => $lastMessage->message,
                'sender_type' => $lastMessage->sender_type,
                'created_at' => $lastMessage->created_at,
            ] : null,
            'unread_count' => $unreadCount,
            'created_at' => $chat->created_at,
            'updated_at' => $chat->updated_at,
        ];
    }
}
