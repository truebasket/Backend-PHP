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
    return (int) $user->id === (int) $id;
});

/**
 * Private channel for chat messages
 * Allows only chat participants to listen to messages
 * 
 * Format: chat.{chat_id}
 */
Broadcast::private('chat.{chatId}', function ($user, $chatId) {
    $chat = \App\Models\Chat::find($chatId);

    if (!$chat) {
        return false;
    }

    // Allow access if user is a participant in the chat
    return $chat->canAccess($user->id, 'user');
});

/**
 * Alternative: Channel for partner receiving messages
 */
Broadcast::private('chat-partner.{chatId}', function ($user, $chatId) {
    // This would be used for partner authentication
    // For now, using API token authentication in ChatController
    return true;
});

/**
 * Alternative: Channel for admin receiving messages
 */
Broadcast::private('chat-admin.{chatId}', function ($user, $chatId) {
    // This would be used for admin authentication
    // For now, using API token authentication in ChatController
    return true;
});
