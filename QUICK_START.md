# Pronto Backend - Quick Start Guide

## Project: Pronto Maid Hiring App - Backend API

### Quick Links
- 📄 [Implementation Complete](IMPLEMENTATION_COMPLETE.md)
- 🧪 [Test Results](API_TEST_RESULTS.md)
- 📝 [Sanctum Migration Notes](SANCTUM_MIGRATION_NOTES.md)
- 🔐 [Authentication Docs](AUTHENTICATION_API.md)
- 🔥 [Firebase Setup](FIREBASE_OTP_SETUP.md)

---

## Getting Started (5 Minutes)

### 1. Start the Server
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### 2. Test the API

**Generate OTP:**
```powershell
$body = @{phone='9999999999'; pin='1234'} | ConvertTo-Json
Invoke-RestMethod -Uri "http://localhost:8000/api/auth/login" -Method POST -ContentType "application/json" -Body $body
```

**Check OTP:**
```bash
# View: storage/logs/otp.log
```

**Verify OTP:**
```powershell
$body = @{phone='9999999999'; otp='123456'} | ConvertTo-Json
Invoke-RestMethod -Uri "http://localhost:8000/api/auth/verify-otp" -Method POST -ContentType "application/json" -Body $body
```

---

## Project Structure

```
Pronto Backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Auth/AuthController.php      # Authentication logic
│   │   └── Middleware/
│   │       └── VerifyApiToken.php           # Token verification
│   ├── Models/
│   │   └── User.php                         # User model (OTP + token fields)
│   └── Services/
│       ├── TokenService.php                 # Token management
│       ├── FirebaseSmsService.php           # SMS delivery
│       └── SmsServiceInterface.php          # SMS contract
│
├── routes/
│   └── api.php                              # API route definitions
│
├── database/
│   ├── migrations/
│   │   ├── ..._create_users_table.php       # Base users table
│   │   ├── ..._add_otp_to_users_table.php   # OTP fields
│   │   └── ..._add_api_token_to_users_table.php # Token fields
│   └── seeders/
│       └── DatabaseSeeder.php
│
├── config/
│   └── firebase.php                         # Firebase configuration
│
├── storage/
│   └── logs/
│       ├── laravel.log                      # Main logs
│       └── otp.log                          # OTP logs (development)
│
├── bootstrap/
│   └── app.php                              # App bootstrap & middleware
│
└── .env                                     # Environment configuration
```

---

## Current Features

### ✅ Authentication System
- OTP-based passwordless login
- Phone number as primary identifier
- 6-digit OTP with 10-minute expiration
- Bearer token authentication
- Token-based API protection
- Token revocation on logout

### ✅ API Endpoints
- `POST /api/auth/login` - Generate OTP
- `POST /api/auth/verify-otp` - Verify OTP & get token
- `POST /api/auth/resend-otp` - Resend OTP
- `POST /api/auth/logout` - Logout & revoke token

### ✅ Services
- TokenService: Token life cycle management
- FirebaseSmsService: SMS delivery (logging in dev)
- VerifyApiToken: Route protection middleware

---

## Development Workflow

### Adding a New Protected Endpoint

1. **Create Controller:**
```php
// app/Http/Controllers/SomeController.php
namespace App\Http\Controllers;

class SomeController extends Controller {
    public function store() {
        // Access authenticated user with: auth()->user()
        $user = auth()->user();
    }
}
```

2. **Add Route:**
```php
// routes/api.php
Route::middleware('verify.api.token')->group(function () {
    Route::post('some-route', 'App\Http\Controllers\SomeController@store');
});
```

3. **Test with Token:**
```powershell
$token = "pronto_..."
$headers = @{"Authorization"="Bearer $token"}
Invoke-RestMethod -Uri "http://localhost:8000/api/some-route" -Headers $headers -Method POST
```

---

## Common Tasks

### Run Migrations
```bash
php artisan migrate
```

### Rollback Migrations
```bash
php artisan migrate:rollback
```

### Clear Logs
```bash
rm storage/logs/laravel.log
rm storage/logs/otp.log
```

### Test with Tinker
```bash
php artisan tinker
> use App\Models\User;
> User::first();
```

### View Database
```bash
# Using MySQL CLI
mysql -u root -p pronto
> SELECT * FROM users\G
```

---

## Firebase Configuration

### For Development
OTPs are logged to `storage/logs/otp.log` - no real SMS needed

### For Production
1. Get Firebase credentials from Firebase Console
2. Add to `.env`:
   ```env
   FIREBASE_API_KEY=xxx
   FIREBASE_PROJECT_ID=xxx
   FIREBASE_AUTH_DOMAIN=xxx
   ```
3. Real SMS will be sent (modify FirebaseSmsService)

---

## Troubleshooting

### Port 8000 Already in Use
```bash
# Find process
netstat -ano | findstr :8000
# Kill process
taskkill /PID <PID> /F
# Or use different port
php artisan serve --port=8001
```

### Database Connection Error
```bash
# Check .env DATABASE_* settings
# Ensure MySQL is running
# Test connection: php artisan db:table users
```

### "Token not found" Error
```bash
# Check Authorization header is being sent
# Verify token exists in database: 
# SELECT api_token FROM users WHERE id=1;
```

### OTP Not Showing
```bash
# Check storage/logs/otp.log
# Ensure storage directory is writable
# Check firestore.php config file path
```

---

## Next Steps for Team

### Phase 1 (Current) ✅
- [x] OTP authentication system
- [x] Bearer token authentication
- [x] API protection middleware

### Phase 2 (User Management)
- [ ] User profile endpoints
- [ ] User preferences
- [ ] Account deletion
- [ ] Phone number change

### Phase 3 (Service Provider)
- [ ] Maid/Provider listings
- [ ] Provider profiles
- [ ] Availability management
- [ ] Service categories

### Phase 4 (Bookings)
- [ ] Create bookings
- [ ] Booking status
- [ ] Booking history
- [ ] Cancellation

### Phase 5 (Payments)
- [ ] Payment integration
- [ ] Invoice generation
- [ ] Payment history
- [ ] Refunds

### Phase 6 (Reviews)
- [ ] Add reviews
- [ ] View ratings
- [ ] Review history
- [ ] Report system

### Phase 7 (Notifications)
- [ ] Push notifications
- [ ] In-app notifications
- [ ] Email notifications
- [ ] Notification preferences

---

## Performance Tips

1. **Optimize Database Queries**
   ```php
   // Good: Single query
   $user = User::with('bookings')->find($id);
   
   // Bad: N+1 queries
   foreach(User::all() as $user) {
       $bookings = $user->bookings;
   }
   ```

2. **Use API Resource Classes**
   ```php
   // Resources/UserResource.php
   return new UserResource($user);
   ```

3. **Cache Frequently Accessed Data**
   ```php
   Cache::remember('key', 3600, fn() => User::count());
   ```

4. **Use Database Indexing**
   ```php
   $table->index('phone');
   $table->index('api_token');
   ```

---

## Security Checklist

- ✅ HTTPS required for production
- ✅ Tokens stored securely (hashed in future)
- ⚠️ Add rate limiting to prevent brute force
- ⚠️ Add CORS for Flutter app domain
- ⚠️ Upgrade token expiration (add auto-refresh)
- ⚠️ Add request validation (already done)
- ⚠️ Implement audit logging

---

## Contact & Support

For issues or questions:
1. Check logs in `storage/logs/`
2. Review error messages (they're descriptive)
3. Check [API docs](AUTHENTICATION_API.md)
4. Ask team lead

---

## Quick Reference: Authentication Flow

```
User opens app
    ↓
Enters phone: 9999999999
    ↓
[Call: POST /api/auth/login]
    → Response: OTP sent, expires in 600s
    → Backend: Stores OTP in DB, logs to file
    ↓
Receives SMS with: 123456
    ↓
Enters OTP: 123456
    ↓
[Call: POST /api/auth/verify-otp]
    → Response: {token: "pronto_...", user: {...}}
    → Backend: Verifies OTP, generates token
    ↓
Stores token in device secure storage
    ↓
Calls protected endpoints with:
    Header: "Authorization: Bearer pronto_..."
    ↓
[Call: POST /api/auth/logout]
    → Response: Logged out, token revoked
    → Backend: Removes token from DB
    ↓
End session
```

---

**Happy Coding! 🚀**

Start with the test results to see what's working, then explore the source code to understand the implementation.
