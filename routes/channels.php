<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel instance may be used to
| authorize and access the broadcast channel at any present time.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    if (!$user instanceof \App\Models\User) {
        return false;
    }

    return (int) $user->id === (int) $id;
});

/**
 * Private channel for chat messages
 * Allows only chat participants to listen to messages
 * 
 * Format: chat.{chat_id}
 */
// Use Broadcast::channel (not Broadcast::private). In Laravel 11+, Broadcast::private()
// is only for the fluent anonymous broadcast API and does NOT register auth callbacks.
Broadcast::channel('chat.{chatId}', function ($user, $chatId) {
    $chat = \App\Models\Chat::find($chatId);

    if (!$chat) {
        return false;
    }

    if ($user instanceof \App\Models\User) {
        return $chat->canAccess($user->id, 'user');
    }

    if ($user instanceof \App\Models\Partner) {
        return $chat->canAccess($user->id, 'partner');
    }

    return false;
});

/**
 * Alternative: Channel for partner receiving messages
 */
Broadcast::channel('chat-partner.{chatId}', function ($user, $chatId) {
    // This would be used for partner authentication
    // For now, using API token authentication in ChatController
    return true;
});

/**
 * Alternative: Channel for admin receiving messages
 */
Broadcast::channel('chat-admin.{chatId}', function ($user, $chatId) {
    // This would be used for admin authentication
    // For now, using API token authentication in ChatController
    return true;
});
