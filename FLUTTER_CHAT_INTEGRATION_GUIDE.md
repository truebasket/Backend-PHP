# Flutter Real-Time Chat System Integration Guide

Complete setup guide for Flutter frontend to integrate with Pronto's real-time chat system.

## 📱 Overview

This guide covers:
- Setting up WebSocket connection to Laravel backend
- Real-time message receiving
- Sending messages
- Chat list management
- Unread message handling
- Image uploads in chat

---

## Step 1: Add Dependencies

Update `pubspec.yaml`:

```yaml
dependencies:
  flutter:
    sdk: flutter
  
  # HTTP & API
  http: ^1.1.0
  dio: ^5.3.0
  
  # WebSocket & Real-time
  pusher_channels_flutter: ^1.3.0
  laravel_echo: ^1.0.0
  
  # State Management
  provider: ^6.0.0
  get_it: ^7.5.0
  
  # Local Storage
  shared_preferences: ^2.2.0
  
  # UI & Media
  image_picker: ^1.0.0
  cached_network_image: ^3.3.0
  intl: ^0.19.0
  
  # Utilities
  uuid: ^4.0.0
```

Run:
```bash
flutter pub get
```

---

## Step 2: Environment Configuration

Create `lib/config/app_config.dart`:

```dart
class AppConfig {
  // API Configuration
  static const String apiBaseUrl = 'http://192.168.x.x:8000/api'; // Use your server IP
  static const String apiTimeout = '30'; // seconds

  // Laravel Reverb WebSocket Configuration
  static const String wsBaseUrl = 'ws://192.168.x.x:8080'; // Reverb server URL
  static const String wsScheme = 'ws'; // 'ws' for local/http, 'wss' for HTTPS
  
  // Reverb App Key (from .env REVERB_APP_KEY)
  static const String reverbAppKey = 'wtavjyaix5afoalnp2bq';

  // Chat Configuration
  static const int messagePageLimit = 50;
  static const int chatListPageLimit = 20;
}
```

Create `lib/config/env.dart` for environment-specific config:

```dart
enum Environment { development, staging, production }

class EnvConfig {
  static const Environment environment = Environment.development;

  static String getApiBaseUrl() {
    switch (environment) {
      case Environment.development:
        return 'http://192.168.x.x:8000/api';
      case Environment.staging:
        return 'https://staging-api.pronto.com/api';
      case Environment.production:
        return 'https://api.pronto.com/api';
    }
  }

  static String getReverbUrl() {
    switch (environment) {
      case Environment.development:
        return 'ws://192.168.x.x:8080';
      case Environment.staging:
        return 'wss://staging-reverb.pronto.com';
      case Environment.production:
        return 'wss://reverb.pronto.com';
    }
  }
}
```

---

## Step 3: API Service Layer

Create `lib/services/api_service.dart`:

```dart
import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../config/app_config.dart';

class ApiService {
  late Dio _dio;
  late SharedPreferences _prefs;

  ApiService() {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiBaseUrl,
        connectTimeout: Duration(seconds: 30),
        receiveTimeout: Duration(seconds: 30),
      ),
    );

    // Add interceptor for auth token
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          _prefs = await SharedPreferences.getInstance();
          String? token = _prefs.getString('api_token');
          
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          
          return handler.next(options);
        },
        onError: (DioException e, handler) {
          // Handle 401 - token expired
          if (e.response?.statusCode == 401) {
            // Redirect to login
          }
          return handler.next(e);
        },
      ),
    );
  }

  // Create or Get Chat
  Future<Map<String, dynamic>> createOrGetChat({
    required String type, // 'user_admin' or 'user_partner'
    int? partnerId,
    int? jobId,
  }) async {
    try {
      final response = await _dio.post('/chats/create-or-get', data: {
        'type': type,
        if (partnerId != null) 'partner_id': partnerId,
        if (jobId != null) 'job_id': jobId,
      });

      return response.data['data'];
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }

  // Send Message
  Future<Map<String, dynamic>> sendMessage({
    required int chatId,
    required String message,
    String messageType = 'text',
    String? filePath,
  }) async {
    try {
      FormData formData = FormData.fromMap({
        'message': message,
        'message_type': messageType,
        if (filePath != null && messageType == 'image')
          'file': await MultipartFile.fromFile(
            filePath,
            filename: 'message_${DateTime.now().millisecondsSinceEpoch}.jpg',
          ),
      });

      final response = await _dio.post(
        '/chats/$chatId/messages',
        data: formData,
      );

      return response.data['data'];
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }

  // Get Messages
  Future<Map<String, dynamic>> getMessages({
    required int chatId,
    int page = 1,
    int limit = 50,
  }) async {
    try {
      final response = await _dio.get(
        '/chats/$chatId/messages',
        queryParameters: {
          'page': page,
          'limit': limit,
        },
      );

      return response.data['data'];
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }

  // Get All Chats
  Future<Map<String, dynamic>> getChats({
    String? type,
    int page = 1,
    int limit = 20,
  }) async {
    try {
      final response = await _dio.get(
        '/chats',
        queryParameters: {
          'page': page,
          'limit': limit,
          if (type != null) 'type': type,
        },
      );

      return response.data['data'];
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }

  // Get Unread Count
  Future<Map<String, dynamic>> getUnreadCount() async {
    try {
      final response = await _dio.get('/chats/unread-count');
      return response.data['data'];
    } on DioException catch (e) {
      throw _handleError(e);
    }
  }

  String _handleError(DioException error) {
    if (error.response != null) {
      final errors = error.response!.data['errors'];
      if (errors is List) {
        return errors.first ?? 'An error occurred';
      }
      if (errors is Map) {
        return errors.values.first.toString();
      }
      return errors.toString();
    }
    return error.message ?? 'Network error';
  }
}
```

---

## Step 4: WebSocket Service (Laravel Reverb)

Create `lib/services/websocket_service.dart`:

```dart
import 'package:laravel_echo/laravel_echo.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import '../config/env.dart';
import 'package:shared_preferences/shared_preferences.dart';

class WebSocketService {
  late Echo echo;
  late PusherChannelsFlutter pusher;
  final Map<int, Function> chatListeners = {};

  Future<void> initialize() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('api_token') ?? '';

    // Initialize Pusher client for Reverb
    pusher = PusherChannelsFlutter();
    
    await pusher.init(
      apiKey: 'wtavjyaix5afoalnp2bq', // From .env REVERB_APP_KEY
      cluster: 'mt',
      host: 'localhost', // Reverb host
      port: 8080, // Reverb port
      scheme: 'ws', // Use 'wss' for HTTPS
      onAuthorizer: (channelName, socketId, options) async {
        // Perform any custom auth here
        return Response(
          status: 200,
          headers: {
            'Authorization': 'Bearer $token',
          },
        );
      },
    );

    // Alternative: Using Laravel Echo directly with Reverb
    echo = Echo(
      broadcaster: 'pusher',
      client: pusher,
      auth: {
        'headers': {
          'Authorization': 'Bearer $token',
        }
      },
    );

    // Connection listeners
    pusher.onConnectionStateChange((try_) {
      if (try_.currentAttempt == 0) {
        print('✅ Reverb WebSocket connected');
      } else {
        print('⚠️ Reverb reconnecting (attempt ${try_.currentAttempt})');
      }
    });

    pusher.onError((message, code, error) {
      print('❌ Reverb error: $message (Code: $code)');
    });
  }

  /// Listen for messages in a specific chat
  void listenToChatMessages(
    int chatId,
    Function(Map<String, dynamic>) onMessageReceived,
  ) {
    try {
      pusher.subscribe(channelName: 'private-chat.$chatId')
          .onMessage((event) {
        if (event.data is Map) {
          final message = event.data as Map<String, dynamic>;
          print('📨 Message received: ${message['message']}');
          onMessageReceived(message);
        }
      });

      // Store listener reference for cleanup
      chatListeners[chatId] = onMessageReceived;
      
      print('🎧 Listening to chat.$chatId');
    } catch (e) {
      print('Error listening to chat: $e');
    }
  }

  /// Stop listening to chat messages
  void stopListeningToChatMessages(int chatId) {
    try {
      pusher.unsubscribe(channelName: 'private-chat.$chatId');
      chatListeners.remove(chatId);
      print('🔇 Stopped listening to chat.$chatId');
    } catch (e) {
      print('Error stopping listener: $e');
    }
  }

  /// Stop listening to all chats
  void stopListeningToAllChats() {
    chatListeners.forEach((chatId, _) {
      try {
        pusher.unsubscribe(channelName: 'private-chat.$chatId');
      } catch (e) {
        print('Error unsubscribing: $e');
      }
    });
    chatListeners.clear();
  }

  /// Disconnect WebSocket
  void disconnect() {
    stopListeningToAllChats();
    pusher.disconnect();
    print('🔌 WebSocket disconnected');
  }

  /// Get connection status
  Future<bool> isConnected() async {
    // Check if Reverb is reachable
    try {
      // Optional: Implement a ping check
      return true;
    } catch (e) {
      return false;
    }
  }
}
```

---

## Step 5: Chat Models

Create `lib/models/chat_model.dart`:

```dart
class Chat {
  final int id;
  final String type; // 'user_admin' or 'user_partner'
  final int userId;
  final int? partnerId;
  final int? adminId;
  final int? jobId;
  final Participant? otherParticipant;
  final Message? lastMessage;
  final int unreadCount;
  final DateTime createdAt;
  final DateTime updatedAt;

  Chat({
    required this.id,
    required this.type,
    required this.userId,
    this.partnerId,
    this.adminId,
    this.jobId,
    this.otherParticipant,
    this.lastMessage,
    this.unreadCount = 0,
    required this.createdAt,
    required this.updatedAt,
  });

  factory Chat.fromJson(Map<String, dynamic> json) {
    return Chat(
      id: json['id'],
      type: json['type'],
      userId: json['user_id'],
      partnerId: json['partner_id'],
      adminId: json['admin_id'],
      jobId: json['job_id'],
      otherParticipant: json['other_participant'] != null
          ? Participant.fromJson(json['other_participant'])
          : null,
      lastMessage: json['last_message'] != null
          ? Message.fromJson(json['last_message'])
          : null,
      unreadCount: json['unread_count'] ?? 0,
      createdAt: DateTime.parse(json['created_at']),
      updatedAt: DateTime.parse(json['updated_at']),
    );
  }
}

class Message {
  final int id;
  final int chatId;
  final int senderId;
  final String senderType; // 'user', 'partner', 'admin'
  final String? senderName;
  final String? senderPhoto;
  final String message;
  final String messageType; // 'text' or 'image'
  final String? fileUrl;
  final bool isRead;
  final DateTime createdAt;

  Message({
    required this.id,
    required this.chatId,
    required this.senderId,
    required this.senderType,
    this.senderName,
    this.senderPhoto,
    required this.message,
    this.messageType = 'text',
    this.fileUrl,
    this.isRead = false,
    required this.createdAt,
  });

  factory Message.fromJson(Map<String, dynamic> json) {
    return Message(
      id: json['id'],
      chatId: json['chat_id'],
      senderId: json['sender_id'],
      senderType: json['sender_type'],
      senderName: json['sender_name'],
      senderPhoto: json['sender_photo'],
      message: json['message'],
      messageType: json['message_type'] ?? 'text',
      fileUrl: json['file_url'],
      isRead: json['is_read'] ?? false,
      createdAt: DateTime.parse(json['created_at']),
    );
  }
}

class Participant {
  final int id;
  final String name;
  final String? photo;

  Participant({
    required this.id,
    required this.name,
    this.photo,
  });

  factory Participant.fromJson(Map<String, dynamic> json) {
    return Participant(
      id: json['id'],
      name: json['name'],
      photo: json['photo'],
    );
  }
}
```

---

## Step 6: Chat Provider (State Management)

Create `lib/providers/chat_provider.dart`:

```dart
import 'package:flutter/foundation.dart';
import '../models/chat_model.dart';
import '../services/api_service.dart';
import '../services/websocket_service.dart';

class ChatProvider extends ChangeNotifier {
  final ApiService apiService;
  final WebSocketService wsService;

  List<Chat> chats = [];
  List<Message> currentChatMessages = [];
  int? currentChatId;
  bool isLoading = false;
  int totalUnread = 0;

  ChatProvider({
    required this.apiService,
    required this.wsService,
  });

  /// Load all chats
  Future<void> loadChats({String? type}) async {
    isLoading = true;
    notifyListeners();

    try {
      final data = await apiService.getChats(type: type);
      chats = (data['chats'] as List)
          .map((c) => Chat.fromJson(c))
          .toList();
      notifyListeners();
    } catch (e) {
      print('Error loading chats: $e');
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  /// Create or get chat
  Future<Chat?> createOrGetChat({
    required String type,
    int? partnerId,
    int? jobId,
  }) async {
    try {
      final data = await apiService.createOrGetChat(
        type: type,
        partnerId: partnerId,
        jobId: jobId,
      );
      
      final chat = Chat.fromJson(data);
      
      // Add to chats list if not already there
      if (!chats.any((c) => c.id == chat.id)) {
        chats.insert(0, chat);
      }
      
      notifyListeners();
      return chat;
    } catch (e) {
      print('Error creating/getting chat: $e');
      return null;
    }
  }

  /// Open chat and load messages
  Future<void> openChat(int chatId) async {
    currentChatId = chatId;
    isLoading = true;
    notifyListeners();

    try {
      // Load messages
      final data = await apiService.getMessages(chatId: chatId, limit: 50);
      currentChatMessages = (data['messages'] as List)
          .map((m) => Message.fromJson(m))
          .toList()
          .reversed
          .toList();

      // Listen for real-time messages
      wsService.listenToChatMessages(
        chatId,
        (message) {
          final newMessage = Message.fromJson(message);
          currentChatMessages.add(newMessage);
          notifyListeners();
        },
      );

      notifyListeners();
    } catch (e) {
      print('Error opening chat: $e');
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  /// Send message
  Future<void> sendMessage(String content, {String? filePath}) async {
    try {
      final message = await apiService.sendMessage(
        chatId: currentChatId!,
        message: content,
        messageType: filePath != null ? 'image' : 'text',
        filePath: filePath,
      );

      // Add to local list (real-time event will also add it)
      final newMessage = Message.fromJson(message);
      currentChatMessages.add(newMessage);
      notifyListeners();
    } catch (e) {
      print('Error sending message: $e');
    }
  }

  /// Load unread count
  Future<void> loadUnreadCount() async {
    try {
      final data = await apiService.getUnreadCount();
      totalUnread = data['total_unread'] ?? 0;
      notifyListeners();
    } catch (e) {
      print('Error loading unread count: $e');
    }
  }

  /// Close chat
  void closeChat() {
    if (currentChatId != null) {
      wsService.stopListeningToChatMessages(currentChatId!);
    }
    currentChatId = null;
    currentChatMessages = [];
    notifyListeners();
  }

  @override
  void dispose() {
    wsService.stopListeningToAllChats();
    super.dispose();
  }
}
```

---

## Step 7: UI Screens

Create `lib/screens/chat_list_screen.dart`:

```dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../providers/chat_provider.dart';
import 'chat_detail_screen.dart';

class ChatListScreen extends StatefulWidget {
  @override
  State<ChatListScreen> createState() => _ChatListScreenState();
}

class _ChatListScreenState extends State<ChatListScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      final provider = context.read<ChatProvider>();
      provider.loadChats();
      provider.loadUnreadCount();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Messages'),
        elevation: 0,
      ),
      body: Consumer<ChatProvider>(
        builder: (context, provider, child) {
          if (provider.isLoading && provider.chats.isEmpty) {
            return Center(child: CircularProgressIndicator());
          }

          if (provider.chats.isEmpty) {
            return Center(
              child: Text('No chats yet'),
            );
          }

          return ListView.builder(
            itemCount: provider.chats.length,
            itemBuilder: (context, index) {
              final chat = provider.chats[index];
              
              return ListTile(
                leading: CircleAvatar(
                  backgroundImage: chat.otherParticipant?.photo != null
                      ? NetworkImage(chat.otherParticipant!.photo!)
                      : null,
                  child: chat.otherParticipant?.photo == null
                      ? Icon(Icons.person)
                      : null,
                ),
                title: Text(chat.otherParticipant?.name ?? 'Unknown'),
                subtitle: Text(
                  chat.lastMessage?.message ?? 'No messages yet',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                trailing: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      _formatTime(chat.lastMessage?.createdAt),
                      style: TextStyle(fontSize: 12),
                    ),
                    if (chat.unreadCount > 0)
                      Container(
                        margin: EdgeInsets.only(top: 4),
                        padding: EdgeInsets.all(4),
                        decoration: BoxDecoration(
                          color: Colors.blue,
                          shape: BoxShape.circle,
                        ),
                        child: Text(
                          '${chat.unreadCount}',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                  ],
                ),
                onTap: () async {
                  await provider.openChat(chat.id);
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => ChatDetailScreen(chat: chat),
                    ),
                  );
                },
              );
            },
          );
        },
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () {
          // Start new admin support chat
          context.read<ChatProvider>().createOrGetChat(type: 'user_admin');
        },
        child: Icon(Icons.add),
      ),
    );
  }

  String _formatTime(DateTime? dateTime) {
    if (dateTime == null) return '';
    return DateFormat('HH:mm').format(dateTime);
  }
}
```

Create `lib/screens/chat_detail_screen.dart`:

```dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import '../models/chat_model.dart';
import '../providers/chat_provider.dart';

class ChatDetailScreen extends StatefulWidget {
  final Chat chat;

  ChatDetailScreen({required this.chat});

  @override
  State<ChatDetailScreen> createState() => _ChatDetailScreenState();
}

class _ChatDetailScreenState extends State<ChatDetailScreen> {
  late TextEditingController _messageController;
  final ImagePicker _imagePicker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _messageController = TextEditingController();
  }

  @override
  void dispose() {
    _messageController.dispose();
    context.read<ChatProvider>().closeChat();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.chat.otherParticipant?.name ?? 'Chat'),
        elevation: 0,
      ),
      body: Column(
        children: [
          Expanded(
            child: Consumer<ChatProvider>(
              builder: (context, provider, _) {
                if (provider.currentChatMessages.isEmpty) {
                  return Center(child: Text('No messages'));
                }

                return ListView.builder(
                  reverse: true,
                  itemCount: provider.currentChatMessages.length,
                  itemBuilder: (context, index) {
                    final message = provider
                        .currentChatMessages[
                            provider.currentChatMessages.length - 1 - index];
                    return _buildMessageBubble(message);
                  },
                );
              },
            ),
          ),
          Divider(height: 1),
          _buildMessageInput(),
        ],
      ),
    );
  }

  Widget _buildMessageBubble(Message message) {
    final isCurrentUser = message.senderType == 'user'; // Adjust based on auth

    return Align(
      alignment: isCurrentUser ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: EdgeInsets.symmetric(vertical: 4, horizontal: 12),
        padding: EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isCurrentUser ? Colors.blue : Colors.grey[300],
          borderRadius: BorderRadius.circular(12),
        ),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.75,
        ),
        child: Column(
          crossAxisAlignment: isCurrentUser
              ? CrossAxisAlignment.end
              : CrossAxisAlignment.start,
          children: [
            if (message.messageType == 'image' && message.fileUrl != null)
              GestureDetector(
                onTap: () {
                  // Show full image
                },
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Image.network(
                    message.fileUrl!,
                    width: 200,
                    height: 200,
                    fit: BoxFit.cover,
                  ),
                ),
              )
            else
              Text(
                message.message,
                style: TextStyle(
                  color: isCurrentUser ? Colors.white : Colors.black,
                ),
              ),
            SizedBox(height: 4),
            Text(
              DateFormat('HH:mm').format(message.createdAt),
              style: TextStyle(
                fontSize: 10,
                color: isCurrentUser ? Colors.white70 : Colors.grey[600],
              ),
            ),
          ],
        ),
      );
    );
  }

  Widget _buildMessageInput() {
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.all(8),
        child: Row(
          children: [
            IconButton(
              icon: Icon(Icons.attach_file),
              onPressed: () async {
                final image = await _imagePicker.pickImage(
                  source: ImageSource.gallery,
                );
                if (image != null) {
                  await context.read<ChatProvider>().sendMessage(
                    '[Image]',
                    filePath: image.path,
                  );
                }
              },
            ),
            Expanded(
              child: TextField(
                controller: _messageController,
                decoration: InputDecoration(
                  hintText: 'Type a message...',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(24),
                  ),
                  contentPadding:
                      EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                ),
                minLines: 1,
                maxLines: 5,
              ),
            ),
            SizedBox(width: 8),
            FloatingActionButton(
              mini: true,
              onPressed: () {
                if (_messageController.text.isNotEmpty) {
                  context.read<ChatProvider>().sendMessage(
                    _messageController.text,
                  );
                  _messageController.clear();
                }
              },
              child: Icon(Icons.send),
            ),
          ],
        ),
      ),
    );
  }
}
```

---

## Step 8: Main App Setup

Update `lib/main.dart`:

```dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:get_it/get_it.dart';
import 'services/api_service.dart';
import 'services/websocket_service.dart';
import 'providers/chat_provider.dart';
import 'screens/chat_list_screen.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Setup service locator
  final getIt = GetIt.instance;
  getIt.registerSingleton<ApiService>(ApiService());
  getIt.registerSingleton<WebSocketService>(WebSocketService());

  // Initialize WebSocket
  await getIt<WebSocketService>().initialize();

  runApp(MyApp());
}

class MyApp extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Pronto Chat',
      theme: ThemeData(
        primarySwatch: Colors.blue,
        useMaterial3: true,
      ),
      home: MultiProvider(
        providers: [
          ChangeNotifierProvider(
            create: (_) => ChatProvider(
              apiService: GetIt.instance<ApiService>(),
              wsService: GetIt.instance<WebSocketService>(),
            ),
          ),
        ],
        child: ChatListScreen(),
      ),
    );
  }
}
```

---

## Step 9: Platform-Specific Setup

### Android (`android/app/AndroidManifest.xml`)

Add permissions:

```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.READ_EXTERNAL_STORAGE" />
<uses-permission android:name="android.permission.WRITE_EXTERNAL_STORAGE" />
```

### iOS (`ios/Podfile`)

Ensure minimum platform version:

```ruby
post_install do |installer|
  installer.pods_project.targets.each do |target|
    flutter_additional_ios_build_settings(target)
    target.build_configurations.each do |config|
      config.build_settings['GCC_PREPROCESSOR_DEFINITIONS'] ||= [
        '$(inherited)',
        'PERMISSION_CAMERA=1',
      ]
    end
  end
end
```

---

## Step 10: Testing Checklist

- [ ] Run `flutter pub get`
- [ ] Update `lib/config/app_config.dart` with your server IP
- [ ] Test API endpoint: Login and get `api_token`
- [ ] Test WebSocket connection
- [ ] Test sending text messages
- [ ] Test sending image messages
- [ ] Test real-time message reception
- [ ] Test chat list loading
- [ ] Test unread count display
- [ ] Test multiple chats

---

## Troubleshooting

### WebSocket not connecting
```dart
// Check your server IP and Reverb port in app_config.dart
// Verify Reverb is running: php artisan reverb:start
// Check firewall allows port 8080
// Add debug logging:
echo 'Connecting to: ${EnvConfig.getReverbUrl()}';
```

### Reverb server not running
```bash
# Start Reverb server
php artisan reverb:start --host=0.0.0.0 --port=8080

# Or in debug mode
php artisan reverb:start --debug
```

### Real-time messages not appearing
```dart
// Verify Reverb is connected
print('Connected: ${await wsService.isConnected()}');

// Check channel name matches backend
// Backend: 'chat.123' → Flutter: 'private-chat.123'

// Ensure auth token is valid
// Check Laravel logs for errors
```

### CORS Issues
```dart
// If using HTTPS, update config to wss://
// Check Laravel CORS configuration
```

---

## Production Deployment

1. **Setup Laravel Reverb on backend**:
   - Follow [LARAVEL_REVERB_SETUP.md](LARAVEL_REVERB_SETUP.md) for complete setup
   - Configure SSL certificates for `wss://` connections
   - Set up load balancer for multiple Reverb instances
   - Enable Redis scaling

2. **Update Flutter configuration**:
   - Change WS URL to production: `wss://reverb.pronto.com`
   - Update API base URL to production API endpoint
   - Use environment variables via `.env` file support

3. **Environment variables**:
   ```dart
   const String API_BASE_URL = String.fromEnvironment('API_URL');
   const String REVERB_URL = String.fromEnvironment('REVERB_URL');
   ```

4. **Run tests**:
   ```bash
   flutter test
   flutter test integration_test/chat_integration_test.dart
   ```

5. **Build for production**:
   ```bash
   flutter build apk --release
   flutter build ios --release
   ```

6. **Monitor real-time connections**:
   - Check Reverb logs: `tail -f storage/logs/laravel.log`
   - Monitor WebSocket connections on dashboard
   - Setup alerts for connection failures

---

## Complete Project Structure

```
lib/
├── config/
│   ├── app_config.dart
│   └── env.dart
├── models/
│   └── chat_model.dart
├── providers/
│   └── chat_provider.dart
├── screens/
│   ├── chat_list_screen.dart
│   └── chat_detail_screen.dart
├── services/
│   ├── api_service.dart
│   └── websocket_service.dart
└── main.dart
```

---

## API Integration Summary

| Feature | Endpoint | Method |
|---------|----------|--------|
| Create Chat | `/chats/create-or-get` | POST |
| Send Message | `/chats/{id}/messages` | POST |
| Get Messages | `/chats/{id}/messages` | GET |
| Get Chats | `/chats` | GET |
| Unread Count | `/chats/unread-count` | GET |

All endpoints require `Authorization: Bearer {api_token}` header.

---

## Real-Time Event Listening

**Laravel Reverb Integration**:
- **Server**: Laravel Reverb running on `ws://localhost:8080`
- **Channel**: `private-chat.{chatId}`
- **Event**: `SendMessageEvent`
- **Data**: Includes `message`, `sender_id`, `sender_type`, `file_url`, `created_at`

**Flutter Reception**:
```dart
pusher.subscribe(channelName: 'private-chat.$chatId')
    .onMessage((event) {
  print('Message received: ${event.data['message']}');
});
```

---

## Backend Setup Reference

For complete Laravel Reverb backend setup, see:
- [LARAVEL_REVERB_SETUP.md](LARAVEL_REVERB_SETUP.md) - Complete Reverb configuration
- [CHAT_SYSTEM_IMPLEMENTATION.md](CHAT_SYSTEM_IMPLEMENTATION.md) - Chat API implementation
