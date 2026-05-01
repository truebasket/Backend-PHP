# Flutter Chat Integration - Quick Reference Guide

**Quick reference for Flutter developers implementing the chat system.**

---

## 5-Minute Setup

### 1. Get Server Details

From backend team:
- API Base URL: `http://192.168.x.x:8000`
- WebSocket URL: `ws://192.168.x.x:8080`
- Reverb App Key: `wtavjyaix5afoalnp2bq`
- Your API Token: (get from login)

### 2. Add to pubspec.yaml

```yaml
dependencies:
  dio: ^5.3.0
  pusher_channels_flutter: ^1.3.0
  provider: ^6.0.0
  image_picker: ^1.0.0
  shared_preferences: ^2.2.0
  intl: ^0.19.0
  uuid: ^4.0.0
```

### 3. Create app_config.dart

```dart
class AppConfig {
  static const String apiBaseUrl = 'http://YOUR_IP:8000/api';
  static const String wsBaseUrl = 'ws://YOUR_IP:8080';
  static const String reverbAppKey = 'wtavjyaix5afoalnp2bq';
}
```

### 4. Copy Services

- `lib/services/api_service.dart` - HTTP client
- `lib/services/websocket_service.dart` - WebSocket client

### 5. Copy Models

- `lib/models/chat_model.dart` - Data classes

### 6. Copy Provider

- `lib/providers/chat_provider.dart` - State management

### 7. Copy Screens

- `lib/screens/chat_list_screen.dart` - Chat list
- `lib/screens/chat_detail_screen.dart` - Chat detail

### 8. Update main.dart

```dart
import 'package:get_it/get_it.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  final getIt = GetIt.instance;
  getIt.registerSingleton<ApiService>(ApiService());
  getIt.registerSingleton<WebSocketService>(WebSocketService());
  
  await getIt<WebSocketService>().initialize();
  
  runApp(MyApp());
}
```

### 9. Run

```bash
flutter pub get
flutter run
```

---

## Common Code Snippets

### Initialize WebSocket

```dart
final wsService = GetIt.instance<WebSocketService>();
await wsService.initialize();
```

### Create Chat

```dart
final provider = context.read<ChatProvider>();
final chat = await provider.createOrGetChat(
  type: 'user_admin', // or 'user_partner'
  partnerId: 123,
  jobId: 456,
);
```

### Listen to Chat

```dart
await provider.openChat(chatId);
// Messages auto-received via WebSocket
```

### Send Message

```dart
await provider.sendMessage('Hello!');

// Send image
await provider.sendMessage('[Image]', filePath: imagePath);
```

### Get Unread Count

```dart
await provider.loadUnreadCount();
print(provider.totalUnread);
```

---

## Real-Time Event Listening

```dart
wsService.listenToChatMessages(chatId, (message) {
  print('Message: ${message['message']}');
  print('Sender: ${message['sender_name']}');
  // Update UI
});
```

---

## Debugging

### Enable Debug Mode

```dart
// In websocket_service.dart
// Set debugMode = true
```

### Check Connection

```dart
final isConnected = await wsService.isConnected();
print('Connected: $isConnected');
```

### View Logs

Backend:
```bash
php artisan reverb:start --debug
```

Flutter:
```bash
flutter logs
```

---

## Common Issues

| Issue | Solution |
|-------|----------|
| `Connection refused` | Check IP, port 8080 open, Reverb running |
| `No real-time messages` | Verify Reverb running, channel name correct |
| `Image upload fails` | Check storage permissions, file size < 5MB |
| `Token expired` | Re-login to get new token |
| `WebSocket disconnected` | Check network, Reverb still running |

---

## API Endpoints You'll Use

### Create/Get Chat
```
POST /api/chats/create-or-get
{
  "type": "user_admin",
  "partner_id": 123,  // if user_partner
  "job_id": 456       // if user_partner
}
```

### Send Message
```
POST /api/chats/{chatId}/messages
{
  "message": "Hello!",
  "message_type": "text"
}

// With image
multipart/form-data
message: "Check this"
message_type: "image"
file: <binary_image>
```

### Get Messages
```
GET /api/chats/{chatId}/messages?page=1&limit=50
```

### Get Chats
```
GET /api/chats?page=1&limit=20
```

### Unread Count
```
GET /api/chats/unread-count
```

---

## UI Components Needed

1. **Chat List Screen**
   - ListView of chats
   - Avatar + name
   - Last message preview
   - Unread badge
   - Time ago

2. **Chat Detail Screen**
   - Message bubbles (sent/received)
   - Message input field
   - Image attachment button
   - Send button
   - Timestamps on messages

3. **Optional**
   - Typing indicators
   - Read receipts
   - Search chats
   - Delete chat
   - Block user

---

## State You'll Track

```dart
class ChatProvider extends ChangeNotifier {
  List<Chat> chats;           // All chats
  List<Message> messages;      // Messages in current chat
  int currentChatId;           // Currently open chat
  int totalUnread;             // Total unread count
  bool isLoading;              // Loading state
}
```

---

## Test Data Endpoints

Use Postman to test before integrating into Flutter:

1. **Login** → Get `api_token`
2. **Create Admin Chat** → Get `chat_id`
3. **Send Message** → Verify in DB
4. **Get Messages** → Verify pagination
5. **Get Unread Count** → Verify math

---

## Performance Tips

1. **Paginate Messages**
   - Load 50 at a time
   - Lazy load more on scroll

2. **Image Optimization**
   - Compress before upload
   - Max 5MB
   - Cache locally

3. **Connection Management**
   - Reconnect on resume
   - Close on pause
   - Handle network changes

4. **State Management**
   - Only notify when needed
   - Use `Consumer` for specific rebuilds
   - Debounce rapid updates

---

## Checklist Before Release

- [ ] Server IP configured
- [ ] WebSocket connects
- [ ] Text messages work
- [ ] Image messages work
- [ ] Real-time reception works
- [ ] Unread badges show
- [ ] Pagination works
- [ ] Reconnect on failure
- [ ] Error messages displayed
- [ ] No memory leaks
- [ ] Tested on Android
- [ ] Tested on iOS
- [ ] Works offline gracefully

---

## File Reference

| File | Purpose |
|------|---------|
| `app_config.dart` | Server URLs & keys |
| `api_service.dart` | HTTP calls |
| `websocket_service.dart` | WebSocket setup |
| `chat_model.dart` | Data structures |
| `chat_provider.dart` | State management |
| `chat_list_screen.dart` | Chat list UI |
| `chat_detail_screen.dart` | Chat detail UI |

---

## Support

**Full Guides:**
- `FLUTTER_CHAT_INTEGRATION_GUIDE.md` - Complete step-by-step
- `REAL_TIME_CHAT_COMPLETE_SUMMARY.md` - Overview & checklist
- `LARAVEL_REVERB_SETUP.md` - Backend setup

**Backend API:**
- `CHAT_SYSTEM_IMPLEMENTATION.md` - API documentation

---

## Quick Checklist

```
Backend Setup:
☐ Laravel Reverb installed
☐ php artisan reverb:start working
☐ API endpoints responding
☐ Broadcasting working

Flutter Setup:
☐ Dependencies added
☐ app_config.dart configured
☐ Services copied
☐ Models copied
☐ Provider copied
☐ Screens copied
☐ main.dart updated
☐ flutter run succeeds

Integration:
☐ WebSocket connects
☐ Login successful
☐ Chat list loads
☐ Messages send
☐ Messages receive in real-time
☐ Ready for QA
```

---

**Happy coding! 🚀**
