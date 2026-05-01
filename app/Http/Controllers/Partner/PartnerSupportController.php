<?php

namespace App\Http\Controllers\Partner;

use App\Models\SupportMessage;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PartnerSupportController extends Controller
{
    /**
     * Help & Support page
     * Returns contact options + static FAQ list
     */
    public function getHelpSupport(Request $request)
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'contact' => [
                    [
                        'type'        => 'chat',
                        'label'       => 'Chat with Us',
                        'description' => 'Online 24/7',
                        'available'   => true,
                    ],
                    [
                        'type'        => 'call',
                        'label'       => 'Call Support',
                        'description' => '9am - 6pm',
                        'phone'       => '+91-9999999999',
                        'available'   => true,
                    ],
                ],
                'faqs' => [
                    [
                        'question' => 'How can I get more job requests?',
                        'answer'   => 'Complete your profile, stay online, and keep your availability updated. Accept jobs quickly and provide good service to maintain a high rating and receive more bookings.',
                    ],
                    [
                        'question' => 'When will I receive my payment?',
                        'answer'   => 'Payments are processed after the job is completed. The amount is transferred to your registered bank account within 1-3 business days.',
                    ],
                    [
                        'question' => 'How can I update my bank details?',
                        'answer'   => 'Go to Profile → Payment Settings, enter your new bank details and save the changes. Make sure the information is correct.',
                    ],
                    [
                        'question' => 'My rating is low. How can I improve it?',
                        'answer'   => 'Focus on quality service, arrive on time, and communicate well with customers. Good service will help improve your ratings.',
                    ],
                    [
                        'question' => 'What should I do if a customer cancels booking?',
                        'answer'   => 'If a customer cancels, the job will be removed from your schedule and you may receive a notification in the app.',
                    ],
                    [
                        'question' => 'How do I cancel a job if I cannot go?',
                        'answer'   => 'Open the job details, tap Cancel Job, and select a reason. Try to cancel early to avoid affecting your rating.',
                    ],
                    [
                        'question' => 'What should I do if the customer is not responding?',
                        'answer'   => 'Try messaging the customer through the app. If there is still no response, report the case in the Help section.',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Get support chat message history for the logged-in partner
     */
    public function getChatMessages(Request $request)
    {
        $partner = $request->partner();

        $messages = SupportMessage::where('partner_id', $partner->id)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($msg) => [
                'id'          => $msg->id,
                'sender_type' => $msg->sender_type,   // 'partner' | 'support'
                'message'     => $msg->message,
                'is_read'     => $msg->is_read,
                'created_at'  => $msg->created_at->format('Y-m-d H:i:s'),
            ]);

        // If first visit, send a welcome message from support
        if ($messages->isEmpty()) {
            $welcome = SupportMessage::create([
                'partner_id'  => $partner->id,
                'sender_type' => 'support',
                'message'     => 'Namaste! How can I help you today?',
                'is_read'     => false,
            ]);

            $messages = collect([[
                'id'          => $welcome->id,
                'sender_type' => 'support',
                'message'     => $welcome->message,
                'is_read'     => $welcome->is_read,
                'created_at'  => $welcome->created_at->format('Y-m-d H:i:s'),
            ]]);
        }

        // Mark all support messages as read
        SupportMessage::where('partner_id', $partner->id)
            ->where('sender_type', 'support')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'data'    => [
                'agent'    => [
                    'name'   => 'Support Assistant',
                    'status' => 'Online',
                ],
                'messages' => $messages,
            ],
        ]);
    }

    /**
     * Send a message to support (partner → support)
     * Stores the message and sends an automated reply
     */
    public function sendMessage(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $partner = $request->partner();

        // Store partner's message
        $partnerMsg = SupportMessage::create([
            'partner_id'  => $partner->id,
            'sender_type' => 'partner',
            'message'     => $validated['message'],
            'is_read'     => false,
        ]);

        // Auto-reply from support (placeholder until real agent handles it)
        $autoReply = SupportMessage::create([
            'partner_id'  => $partner->id,
            'sender_type' => 'support',
            'message'     => "Thank you for reaching out! Our support team has received your message and will get back to you shortly. In urgent cases, please call us at +91-9999999999 (9am–6pm).",
            'is_read'     => false,
        ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'sent' => [
                    'id'          => $partnerMsg->id,
                    'sender_type' => 'partner',
                    'message'     => $partnerMsg->message,
                    'created_at'  => $partnerMsg->created_at->format('Y-m-d H:i:s'),
                ],
                'reply' => [
                    'id'          => $autoReply->id,
                    'sender_type' => 'support',
                    'message'     => $autoReply->message,
                    'created_at'  => $autoReply->created_at->format('Y-m-d H:i:s'),
                ],
            ],
        ], 201);
    }
}
