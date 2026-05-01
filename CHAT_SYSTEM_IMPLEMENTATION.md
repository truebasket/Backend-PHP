# Real-Time Chat System Implementation Guide

## Overview

This document provides complete setup and usage instructions for the real-time chat system implemented in the Pronto API. The system supports:

1. **User ↔ Admin Chat** - Help & Support conversations
2. **User ↔ Partner Chat** - Job-linked conversations (after job acceptance)

Real-time message delivery is powered by **Laravel Broadcasting** with support for both:
- **Pusher** (recommended for production)
- **Laravel WebSockets** (for self-hosted solutions)

---

## Architecture

### Database Schema

#### `chats` table
```sql
- id: Primary Key
- type: enum('user_admin', 'user_partner')
- user_id: Foreign Key → users.id
- partner_id: Foreign Key → partners.id (nullable for user_admin)
- admin_id: Foreign Key → admin_users.id (nullable for user_partner)
- job_id: Foreign Key → bookings.id (for user_partner chat linking)
- created_at: Timestamp
- updated_at: Timestamp
```

#### `messages` table
```sql
- id: Primary Key
- chat_id: Foreign Key → chats.id
- sender_id: User/Partner/Admin ID
- sender_type: enum('user', 'partner', 'admin')
- message: Message content (text or description for images)
- message_type: enum('text', 'image') - default: 'text'
- file_path: Storage path (nullable, for images)
- file_url: Public URL (nullable, for images)
- is_read: Boolean - default: false
- created_at: Timestamp
- updated_at: Timestamp
```

### Models

#### Chat Model
- Relationships: `user()`, `partner()`, `admin()`, `job()`, `messages()`
- Methods: `canAccess()`, `getOtherParticipant()`, `unreadCount()`

#### Message Model
- Relationships: `chat()`
- Methods: `getSender()`, `markAsRead()`, `getFormattedTimeAttribute()`

---

## Setup & Installation

### Step 1: Run Migrations

```bash
php artisan migrate
```

This creates the `chats` and `messages` tables with proper indexes and foreign keys.

### Step 2: Choose Broadcasting Driver

#### Option A: Using Pusher (Recommended for Production)

1. **Sign up** at https://pusher.com and create an app
2. **Update `.env`**:
```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_HOST=api-mt.pusher.com
PUSHER_PORT=443
PUSHER_SCHEME=https
PUSHER_CLUSTER=mt
```

3. **Install Pusher SDK** (for frontend):
```bash
npm install pusher-js laravel-echo
```

#### Option B: Using Laravel WebSockets (Self-Hosted)

1. **Install Package**:
```bash
composer require beyondcode/laravel-websockets
php artisan vendor:publish --provider="BeyondCode\LaravelWebSockets\WebSocketsServiceProvider"
php artisan migrate
```

2. **Update `.env`**:
```env
BROADCAST_DRIVER=pusher
LARAVEL_WEBSOCKETS_APP_ID=1
LARAVEL_WEBSOCKETS_KEY=pronto-websocket-key
LARAVEL_WEBSOCKETS_SECRET=pronto-websocket-secret
LARAVEL_WEBSOCKETS_HOST=localhost
LARAVEL_WEBSOCKETS_PORT=6001
```

3. **Start WebSocket Server**:
```bash
php artisan websockets:serve
```

### Step 3: Broadcasting Configuration

The system uses private channels for security. Channels are defined in `routes/channels.php`:

```php
Broadcast::private('chat.{chatId}', function ($user, $chatId) {
    $chat = \App\Models\Chat::find($chatId);
    return $chat->canAccess($user->id, 'user');
});
```

---

## API Endpoints

### User Chat Endpoints

Base URL: `/api/chats`

#### 1. Create or Get Chat
```http
POST /api/chats/create-or-get
Content-Type: application/json

{
    "type": "user_admin",  // or "user_partner"
    "partner_id": 123,      // Required if type is "user_partner"
    "job_id": 456           // Required if type is "user_partner"
}
```

**Response** (Success):
```json
{
    "success": true,
    "data": {
        "id": 1,
        "type": "user_admin",
        "user_id": 1,
        "partner_id": null,
        "admin_id": 1,
        "job_id": null,
        "other_participant": {
            "id": 1,
            "name": "Admin User",
            "photo": "https://..."
        },
        "created_at": "2026-04-22 10:30:00",
        "updated_at": "2026-04-22 10:30:00"
    }
}
```

#### 2. Send Message
```http
POST /api/chats/{chat_id}/messages
Content-Type: application/json

{
    "message": "Hello! I need help with my booking",
    "message_type": "text"
}
```

**For Image Messages** (multipart/form-data):
```http
POST /api/chats/{chat_id}/messages
Content-Type: multipart/form-data

{
    "message": "Check this issue",
    "message_type": "image",
    "file": <binary_image_data>
}
```

**Response**:
```json
{
    "success": true,
    "data": {
        "id": 1,
        "chat_id": 1,
        "sender_id": 1,
        "sender_type": "user",
        "sender_name": "John Doe",
        "sender_photo": "https://...",
        "message": "Hello! I need help",
        "message_type": "text",
        "file_url": null,
        "is_read": false,
        "created_at": "2026-04-22 10:31:00"
    }
}
```

#### 3. Get Messages (with Pagination)
```http
GET /api/chats/{chat_id}/messages?page=1&limit=50
```

**Response**:
```json
{
    "success": true,
    "data": {
        "messages": [
            { /* message objects */ },
            ...
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 5,
            "per_page": 50,
            "total": 250
        }
    }
}
```

#### 4. Get All Chats
```http
GET /api/chats?page=1&limit=50&type=user_admin
```

Query Parameters:
- `page`: Page number (default: 1)
- `limit`: Items per page (default: 50, max: 100)
- `type`: Filter by chat type - `user_admin` or `user_partner` (optional)

**Response**:
```json
{
    "success": true,
    "data": {
        "chats": [
            {
                "id": 1,
                "type": "user_admin",
                "other_participant": { /* */ },
                "last_message": {
                    "id": 100,
                    "message": "Admin response...",
                    "sender_type": "admin",
                    "created_at": "2026-04-22 11:00:00"
                },
                "unread_count": 2,
                ...
            }
        ],
        "pagination": { /* */ }
    }
}
```

#### 5. Get Unread Count
```http
GET /api/chats/unread-count
```

**Response**:
```json
{
    "success": true,
    "data": {
        "total_unread": 5,
        "unread_by_chat": {
            "1": 2,
            "3": 3
        }
    }
}
```

---

### Partner Chat Endpoints

Base URL: `/api/partner/chats`

Partners can receive and send messages in user↔partner chats. Endpoints mirror user endpoints:

```http
GET    /api/partner/chats
GET    /api/partner/chats/unread-count
GET    /api/partner/chats/{chat_id}/messages?page=1&limit=50
POST   /api/partner/chats/{chat_id}/messages
```

Same request/response format as user endpoints.

---

## Real-Time Broadcasting Events

### Event: Message.Sent

**Channel**: `private-chat.{chatId}`
**Event Name**: `message.sent`

**Broadcasted Data**:
```json
{
    "id": 1,
    "chat_id": 1,
    "sender_id": 1,
    "sender_type": "user",
    "sender_name": "John Doe",
    "sender_photo": "https://...",
    "message": "New message content",
    "message_type": "text",
    "file_url": null,
    "is_read": false,
    "created_at": "2026-04-22 10:31:00"
}
```

### Frontend Integration (JavaScript Example)

Using **Laravel Echo** with Pusher:

```javascript
// Connect to chat channel
Echo.private(`chat.${chatId}`)
    .listen('SendMessageEvent', (data) => {
        console.log('New message received:', data.message);
        // Update UI with new message
        addMessageToChat(data);
    });

// Alternative: Using Pusher directly
Pusher.subscribe(`private-chat.${chatId}`)
    .bind('message.sent', (data) => {
        console.log('Message:', data);
    });
```

---

## Validation & Authorization

### Access Control

1. **User Chat Access**:
   - Users can only access chats where they are the `user_id`
   - Users can only send messages in chats they belong to

2. **Partner Chat Access**:
   - Partners can only access chats where they are the `partner_id`
   - Partners can only send messages in chats they belong to

3. **Admin Chat Access**:
   - Admins can only access chats where they are the `admin_id`

### Business Logic Validation

1. **User-Partner Chat Creation**:
   - Job (booking) must exist
   - Job must belong to the user
   - Job must have status = `accepted`
   - Partner must be assigned to the job

2. **User-Admin Chat Creation**:
   - User can have multiple chats with different admins
   - System creates/retrieves one per admin

3. **Message Sending**:
   - Sender must be a participant in the chat
   - Sender type must match authenticated user type
   - Message content must not be empty
   - Images must be valid image files (max 5MB)

---

## Testing with Postman

### Setup

1. Create a new Postman Collection
2. Add Bearer Token for user authentication:
   - Go to **Authorization** → **Type: Bearer Token**
   - Enter user's `api_token`

### Test Flow

```
1. POST /api/auth/login                    → Get user api_token
2. POST /api/chats/create-or-get          → Create user_admin chat
3. POST /api/chats/{chat_id}/messages     → Send message
4. GET  /api/chats/{chat_id}/messages     → Get messages
5. GET  /api/chats                         → List all chats
6. GET  /api/chats/unread-count           → Check unread messages
```

### Sample Request Collection

```json
{
  "info": {
    "name": "Pronto Chat System",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Create Chat with Admin",
      "request": {
        "method": "POST",
        "url": "{{base_url}}/api/chats/create-or-get",
        "header": [
          {"key": "Authorization", "value": "Bearer {{user_token}}"},
          {"key": "Content-Type", "value": "application/json"}
        ],
        "body": {
          "mode": "raw",
          "raw": "{\"type\": \"user_admin\"}"
        }
      }
    }
  ]
}
```

---

## Error Handling

### Common Error Responses

**400 - Bad Request**:
```json
{
    "success": false,
    "errors": ["Job must be accepted by the partner before chat"]
}
```

**403 - Unauthorized Access**:
```json
{
    "success": false,
    "errors": ["Unauthorized access to this chat"]
}
```

**404 - Not Found**:
```json
{
    "success": false,
    "errors": ["Chat not found"]
}
```

**422 - Validation Error**:
```json
{
    "success": false,
    "errors": {
        "message": ["The message field is required"],
        "file": ["The file must be an image"]
    }
}
```

**500 - Server Error**:
```json
{
    "success": false,
    "errors": ["Internal server error message"]
}
```

---

## Deployment Checklist

- [ ] Run migrations: `php artisan migrate`
- [ ] Clear cache: `php artisan cache:clear`
- [ ] Update `.env` with broadcasting credentials
- [ ] Test endpoints with Postman
- [ ] Configure Firebase/Pusher in frontend app
- [ ] Set up background job queue for message processing
- [ ] Monitor WebSocket connections (if using Laravel WebSockets)
- [ ] Set up logging for chat events
- [ ] Create admin dashboard for chat moderation

---

## Future Enhancements

1. **Typing Indicators**: Broadcast when user is typing
2. **Seen Status**: Track when messages are read (currently supported, can add `read_at` field)
3. **Message Search**: Full-text search across chat history
4. **Chat Export**: Download chat history as PDF
5. **Message Reactions**: Emoji reactions to messages
6. **File Sharing**: Support for documents, videos, voice notes
7. **Chat Archiving**: Archive old chats
8. **Auto-Response**: Admin auto-responses during off-hours
9. **Rate Limiting**: Prevent spam (add to middleware)
10. **End-to-End Encryption**: Encrypt messages at rest

---

## Support

For issues or questions:
1. Check Laravel Broadcasting documentation: https://laravel.com/docs/broadcasting
2. Pusher documentation: https://pusher.com/docs
3. Laravel WebSockets: https://beyondcode.de/laravel-websockets/
