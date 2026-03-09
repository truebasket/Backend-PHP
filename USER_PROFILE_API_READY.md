# User Profile API - Ready to Test

## ✅ 3 New Endpoints Created

### 1. GET /api/user/profile
Get user profile information

### 2. PUT /api/user/profile  
Update user name, email, phone

### 3. POST /api/user/profile/photo
Upload profile photo

---

## 📝 Test Results

✅ GET Profile - WORKING  
✅ PUT Profile - WORKING  
✅ POST Photo - Ready for Postman

---

## 🚀 How to Test in Postman

### Quick Steps:

1. **Get Token First**
   - POST /api/auth/login: `{"phone":"9876543210","pin":"1234"}`
   - Get OTP from: `storage/logs/otp.log`
   - POST /api/auth/verify-otp: `{"phone":"9876543210","otp":"xxx"}`
   - Copy token from response

2. **Test GET Profile**
   - Method: GET
   - URL: `http://localhost:8000/api/user/profile`
   - Headers: `Authorization: Bearer pronto_xxxxx...`
   - Send → Get ✅ 200 OK

3. **Test PUT Profile**
   - Method: PUT
   - URL: `http://localhost:8000/api/user/profile`
   - Headers: `Authorization: Bearer pronto_xxxxx...`, `Content-Type: application/json`
   - Body: `{"name":"Divya Sethi","email":"divya@pronto.com"}`
   - Send → Get ✅ 200 OK

4. **Test POST Photo**
   - Method: POST
   - URL: `http://localhost:8000/api/user/profile/photo`
   - Headers: `Authorization: Bearer pronto_xxxxx...`
   - Body: form-data → key: "photo" → select image file
   - Send → Get ✅ 200 OK

---

## Files Created/Modified

**Controllers:**
- app/Http/Controllers/User/UserController.php (NEW)

**Database:**
- database/migrations/2026_02_25_000007_add_photo_to_users_table.php (NEW)

**Models:**
- app/Models/User.php (UPDATED - added photo fields)

**Routes:**
- routes/api.php (UPDATED - added user profile routes)

**Tests:**
- test-user-profile.ps1 (NEW - automated test)

**Documentation:**
- POSTMAN_TESTING_GUIDE.md (UPDATED - added user profile endpoints)

---

## Response Examples

**GET /api/user/profile (200 OK)**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Divya Sethi",
    "phone": "9876543210",
    "email": "divya@pronto.com",
    "photo_url": null,
    "created_at": "2025-12-23T10:23:45.000000Z",
    "updated_at": "2025-12-25T18:05:45.000000Z"
  }
}
```

**PUT /api/user/profile (200 OK)**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 1,
    "name": "Divya Sethi",
    "phone": "9876543210",
    "email": "divya@pronto.com",
    "photo_url": null,
    "updated_at": "2025-12-25T18:05:45.000000Z"
  }
}
```

**POST /api/user/profile/photo (200 OK)**
```json
{
  "success": true,
  "message": "Profile photo uploaded successfully",
  "data": {
    "photo_url": "http://localhost:8000/storage/profile_photos/1/photo.jpg",
    "photo_path": "profile_photos/1/photo.jpg"
  }
}
```

---

## Database Schema Updated

Users table now has:
- `photo_path` (nullable string)
- `photo_url` (nullable string)

---

## Next Steps

1. Test all 3 endpoints in Postman
2. If all working → Create next APIs (providers, bookings, etc.)
3. Keep it simple - only code + Postman tests

---

**Status:** Ready for Postman Testing ✅
