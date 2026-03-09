# Firebase OTP Setup Guide for Pronto App

## Overview
This guide explains how to set up Firebase for sending OTP via SMS to your Flutter mobile app users.

## Architecture

```
Mobile App (Flutter)
    ↓
Firebase Auth (receives SMS from Firebase)
    ↓
Backend API (Laravel) - Generates & Verifies OTP
    ↓
Firebase Services
```

## Setup Steps

### Step 1: Create Firebase Project

1. Go to [Firebase Console](https://console.firebase.google.com)
2. Click "Create a new project"
3. Enter project name: `Pronto`
4. Enable Google Analytics (optional)
5. Create the project

### Step 2: Enable Firebase Authentication

1. In Firebase console, go to **Authentication**
2. Click **Get Started**
3. Enable **Phone** sign-in method
4. Add your testing phone numbers (for development)

### Step 3: Get Firebase Credentials

1. Go to **Project Settings** (⚙️ icon)
2. Under **Your apps**, find your Web app
3. Copy these values for `.env`:
   - `FIREBASE_API_KEY` → Web API Key
   - `FIREBASE_PROJECT_ID` → Project ID
   - `FIREBASE_AUTH_DOMAIN` → Auth Domain

### Step 4: Configure Laravel .env

Update your `.env` file with Firebase credentials:

```env
# Firebase Configuration
FIREBASE_API_KEY=AIzaSyD...
FIREBASE_PROJECT_ID=pronto-12345
FIREBASE_AUTH_DOMAIN=pronto-12345.firebaseapp.com
FIREBASE_DATABASE_URL=https://pronto-12345.firebasedatabase.app
FIREBASE_STORAGE_BUCKET=pronto-12345.appspot.com
FIREBASE_MESSAGING_SENDER_ID=123456789012
FIREBASE_APP_ID=1:123456789012:web:abcd1234efgh5678

# OTP Configuration
OTP_LENGTH=6
OTP_EXPIRY_MINUTES=10
SMS_PROVIDER=firebase
```

### Step 5: How It Works

#### Backend (Laravel) Flow:
1. User calls `POST /api/auth/login` with phone number
2. Laravel generates 6-digit OTP
3. OTP is stored in database with 10-minute expiration
4. Laravel calls `FirebaseSmsService` to send SMS
5. During development/testing, OTP is logged to:
   - `storage/logs/otp.log` (for easy access)
   - `storage/logs/laravel.log` (main log)

#### Mobile (Flutter) Flow:
1. User enters phone number in app
2. App calls `POST /api/auth/login`
3. App receives: `{ "success": true, "message": "OTP sent successfully" }`
4. User receives SMS from Firebase with OTP code
5. User enters OTP in app verification screen
6. App calls `POST /api/auth/verify-otp` with phone + OTP
7. Backend verifies OTP and returns API token
8. App stores token and uses for authenticated API calls

### Step 6: Flutter Mobile App Setup

Install Firebase Auth package:

```bash
flutter pub add firebase_auth
```

#### Example Flutter Implementation:

```dart
import 'package:firebase_auth/firebase_auth.dart';
import 'package:dio/dio.dart';

class AuthService {
  final FirebaseAuth _auth = FirebaseAuth.instance;
  final Dio _dio = Dio();

  // Step 1: Request OTP from backend
  Future<void> requestOtp(String phone) async {
    try {
      final response = await _dio.post(
        'http://localhost:8000/api/auth/login',
        data: {
          'phone': phone,
          'pin': '1234', // Static PIN for now
        },
      );
      print('OTP requested: ${response.data}');
    } catch (e) {
      print('Error: $e');
    }
  }

  // Step 2: Verify OTP with backend
  Future<String?> verifyOtp(String phone, String otp) async {
    try {
      final response = await _dio.post(
        'http://localhost:8000/api/auth/verify-otp',
        data: {
          'phone': phone,
          'otp': otp,
        },
      );
      
      if (response.statusCode == 200) {
        final token = response.data['data']['token'];
        // Store token securely
        return token;
      }
    } catch (e) {
      print('Error: $e');
    }
    return null;
  }
}
```

## Development Testing

### View Generated OTPs

During development, OTPs are logged for easy testing:

```bash
# View the OTP log file
cat storage/logs/otp.log

# Or tail the file to watch for new OTPs
tail -f storage/logs/otp.log

# Example output:
# [2026-02-24 15:30:45] 📱 OTP for 9876543210: 123456
```

### Test API Endpoints

```bash
# 1. Request OTP
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"phone": "9876543210", "pin": "1234"}'

# 2. Check the OTP log
cat storage/logs/otp.log

# 3. Verify OTP
curl -X POST http://localhost:8000/api/auth/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"phone": "9876543210", "otp": "123456"}'
```

## Production Deployment

### For Real SMS Delivery:

You have two options:

#### Option 1: Firebase Cloud Messaging (FCM) Setup
1. Create a service account key in Firebase
2. Store the service account JSON
3. Update `FirebaseSmsService` to send real FCM messages

#### Option 2: Third-Party SMS Gateway
Replace Firebase with services like:
- **Twilio** - Industry standard
- **Nexmo/Vonage** - Good rates
- **AWS SNS** - If using AWS
- **Local SMS gateway** - If available in your region

### Environment Variables for Production:

```env
APP_ENV=production
SMS_PROVIDER=firebase  # or twilio, nexmo, aws-sns

# Add credential files
FIREBASE_PRIVATE_KEY_PATH=storage/firebase/service-account-key.json
```

## File Structure

```
app/
├── Http/Controllers/Auth/
│   └── AuthController.php (UPDATED - uses SMS)
├── Services/
│   ├── SmsServiceInterface.php
│   └── FirebaseSmsService.php
└── Models/
    └── User.php

config/
└── firebase.php (NEW)

storage/
├── logs/
│   ├── otp.log (OTP records for testing)
│   └── laravel.log
└── firebase/ (for service account key in production)

.env (UPDATED with Firebase config)
```

## Key Classes

### FirebaseSmsService

```php
// Send OTP via Firebase
$smsService = new FirebaseSmsService();
$smsService->sendOtp('+919876543210', '123456');
```

### AuthController

```php
// Constructor injects Firebase SMS Service
public function __construct(FirebaseSmsService $smsService)
{
    $this->smsService = $smsService;
}

// Uses SMS service in login and resendOtp methods
$this->smsService->sendOtp($phone, $otp);
```

## Troubleshooting

### OTP Not Being Sent
1. Check if `storage/logs/otp.log` has the OTP (confirms backend generation)
2. Verify Firebase credentials in `.env`
3. Check `storage/logs/laravel.log` for errors

### Phone Number Not Formatting Correctly
The `FirebaseSmsService` assumes India (+91) country code for 10-digit numbers. To change:

```php
// In FirebaseSmsService.php, update formatPhoneNumber()
// Change the default country code
```

### Firebase Authentication Not Working
1. Verify `FIREBASE_API_KEY` is correct
2. Ensure phone sign-in is enabled in Firebase Console
3. Check if testing phone number is added to Firebase

## Security Considerations

✓ OTP stored in database with expiration time
✓ OTP is 6 digits (sufficient for SMS)
✓ 10-minute expiration time
✓ Phone-based authentication (no passwords needed)
✓ Sanctum tokens for API authentication
- TODO: Implement rate limiting
- TODO: Add OTP attempt limits (max 3 attempts)
- TODO: Add phone number validation

## Next Steps

1. Get Firebase credentials from Firebase Console
2. Update `.env` with credentials
3. Test the API endpoints with provided curl commands
4. Set up Flutter app with `firebase_auth` package
5. Deploy to production with real SMS service

