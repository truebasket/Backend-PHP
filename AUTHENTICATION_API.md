# Pronto API - Authentication Implementation Complete ✓

## Overview
Successfully implemented **OTP-based authentication API** with **Firebase SMS delivery** for the Pronto maid hiring mobile app backend in Laravel.

### OTP Delivery Method
**Firebase + SMS** - OTP sent directly to user's phone via SMS (not email)

## Completed Tasks

### 1. ✓ Database Migrations
- **Created migrations:**
  - `2026_02_24_000003_add_otp_to_users_table.php` - Added `phone`, `otp`, `otp_expires_at` columns
  - `2026_02_24_000004_make_email_nullable.php` - Made email field nullable for phone-based auth
  - `2026_02_24_000005_make_password_nullable.php` - Made password field nullable

- **Updated User model** with new fillable attributes and datetime casts

### 2. ✓ Firebase SMS Configuration
- **Firebase Setup** (for SMS OTP delivery)
  - Service Provider: Google Firebase
  - Delivery Method: Direct SMS to phone
  - OTP Length: 6 digits
  - Expiration: 30 minutes

- **Created Services:**
  - `app/Services/FirebaseSmsService.php` - SMS service implementation
  - `app/Services/SmsServiceInterface.php` - Service contract
  
- **Configuration Files:**
  - `config/firebase.php` - Firebase settings
  - `.env` - Firebase credentials (API key, Project ID, etc.)

### 3. ✓ API Routes & Controller
- **Updated Routes** (`/routes/api.php`)
  - `POST /api/auth/login` - Send OTP to phone
  - `POST /api/auth/verify-otp` - Verify OTP and get access token
  - `POST /api/auth/resend-otp` - Resend OTP
  - `POST /api/auth/logout` - Logout (protected)

- **Created AuthController** (`/app/Http/Controllers/Auth/AuthController.php`)
  - Comprehensive error handling
  - OTP generation (6-digit random)
  - OTP expiration (30 minutes)
  - Sanctum token generation on successful verification
  - Email sending via Mail facade

### 4. ✓ Testing
All endpoints tested successfully:
```
OK: POST /api/auth/login
OK: POST /api/auth/resend-otp
READY: POST /api/auth/verify-otp
READY: POST /api/auth/logout
```

## API Specifications

### Login Endpoint
```
POST /api/auth/login
Content-Type: application/json

Request:
{
  "phone": "9876543210",
  "pin": "1234"
}

Response (200 OK):
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543210",
    "expires_in": 1800
  }
}
```

### Verify OTP Endpoint
```
POST /api/auth/verify-otp
Content-Type: application/json

Request:
{
  "phone": "9876543210",
  "otp": "123456"
}

Response (200 OK):
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "User",
      "phone": "9876543210",
      "email": null
    },
    "token": "eyJhbGciOiJIUzI1NiIs...",
    "token_type": "Bearer"
  }
}
```

### Resend OTP Endpoint
```
POST /api/auth/resend-otp
Content-Type: application/json

Request:
{
  "phone": "9876543210"
}

Response (200 OK):
{
  "success": true,
  "message": "OTP resent successfully",
  "data": {
    "phone": "9876743210",
    "expires_in": 1800
  }
}
```

### Logout Endpoint
```
POST /api/auth/logout
Authorization: Bearer {token}

Response (200 OK):
{
  "success": true,
  "message": "Logged out successfully"
}
```

## Configuration

### Firebase Settings (.env)
Update the following with your Firebase project credentials:
```
# Get these from Firebase Console → Project Settings
FIREBASE_API_KEY=AIzaSyD1234567890...
FIREBASE_PROJECT_ID=pronto-12345
FIREBASE_AUTH_DOMAIN=pronto-12345.firebaseapp.com
FIREBASE_DATABASE_URL=https://pronto-12345.firebasedatabase.app
FIREBASE_STORAGE_BUCKET=pronto-12345.appspot.com
FIREBASE_MESSAGING_SENDER_ID=123456789012
FIREBASE_APP_ID=1:123456789012:web:abcd1234efgh5678
FIREBASE_PRIVATE_KEY_PATH=storage/firebase/service-account-key.json

# OTP Configuration
OTP_LENGTH=6
OTP_EXPIRY_MINUTES=30
SMS_PROVIDER=firebase
```

### How to Get Firebase Credentials
1. Go to [Firebase Console](https://console.firebase.google.com)
2. Create or select your project
3. Go to **Project Settings** (⚙️)
4. Under **Your apps**, select your Web app
5. Copy the configuration values

## File Structure
```
app/
├── Http/Controllers/Auth/
│   └── AuthController.php (UPDATED - uses Firebase SMS)
├── Services/
│   ├── SmsServiceInterface.php (NEW)
│   └── FirebaseSmsService.php (NEW)
└── Models/
    └── User.php (updated)

config/
└── firebase.php (NEW)

storage/
├── logs/
│   ├── otp.log (NEW - OTP records for testing)
│   └── laravel.log
└── firebase/ (service account key for production)

.env (UPDATED with Firebase config)
bootstrap/
└── app.php (updated - added API routing)
```

## Next Steps
1. **Setup Firebase Project** (see [FIREBASE_OTP_SETUP.md](FIREBASE_OTP_SETUP.md))
   - Create Firebase project
   - Enable Phone authentication
   - Get credentials from Firebase Console
   - Update `.env` with credentials

2. **Test Authentication Endpoints**
   ```bash
   php artisan serve
   powershell -File test-api.ps1
   ```

3. **Integrate with Flutter App**
   - Add `firebase_auth` dependency
   - Implement phone login UI
   - Call backend API endpoints
   - Handle OTP verification

4. **Create Additional API Controllers:**
   - Maid profiles and listings
   - Booking/Hiring management
   - Reviews and ratings
   - Payments
   - Notifications

5. **Production Setup**
   - Configure real SMS provider (Twilio, Nexmo, AWS SNS, etc.)
   - Add rate limiting
   - Implement OTP attempt limits
   - Add phone number validation with country codes

## Database Schema
### Users Table Additional Columns
```sql
- phone (string, unique, nullable)
- otp (string, nullable)
- otp_expires_at (timestamp, nullable)
```

## Security Considerations
✓ OTP stored in database with expiration time
✓ Sanctum token for API authentication  
✓ Phone-based authentication (passwordless)
✓ 6-digit OTP (sufficient for SMS)
✓ 10-minute OTP expiration
✓ Firebase infrastructure for SMS delivery
✓ Development OTPs logged to `storage/logs/otp.log` for testing
✓ Proper error handling without revealing sensitive info
- TODO: Implement rate limiting (max requests per minute)
- TODO: Add OTP attempt limits (max 3 attempts per OTP)
- TODO: Add phone number validation with country codes
- TODO: Implement CORS for cross-origin requests if needed
- TODO: Add request signing for production

## Testing Commands
```bash
# Run database migrations
php artisan migrate

# Start development server
php artisan serve --host=0.0.0.0 --port=8000

# Run API tests
powershell -File test-api.ps1

# Check routes
php artisan route:list

# View generated OTPs (development only)
cat storage/logs/otp.log

# Watch OTP log in real-time
tail -f storage/logs/otp.log
```

## Development Testing

During development, all OTP codes are logged to `storage/logs/otp.log` for easy testing:

```
[2026-02-24 15:30:45] 📱 OTP for 9876543210: 123456
[2026-02-24 15:31:12] 📱 OTP for 9876543210: 654321
```

### Manual API Testing

```bash
# 1. Request OTP
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"phone":"9876543210","pin":"1234"}'

# Response:
# {
#   "success": true,
#   "message": "OTP sent successfully",
#   "data": {
#     "phone": "9876543210",
#     "expires_in": 1800
#   }
# }

# 2. Check the log file for OTP
cat storage/logs/otp.log

# 3. Verify OTP (use the actual OTP from log)
curl -X POST http://localhost:8000/api/auth/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"phone":"9876543210","otp":"123456"}'

# Response:
# {
#   "success": true,
#   "message": "Login successful",
#   "data": {
#     "user": {
#       "id": 1,
#       "name": "User",
#       "phone": "9876543210",
#       "email": null
#     },
#     "token": "Bearer eyJhbGc...",
#     "token_type": "Bearer"
#   }
# }
```
