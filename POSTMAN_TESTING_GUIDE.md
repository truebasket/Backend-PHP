# Pronto Maid API - Postman Testing Guide

**Base URL:** `http://localhost:8000/api`

> **✅ YES, you can use the stored api_token from verify-otp endpoint to test all protected endpoints!**
> After verify-otp response contains `api_token`, copy it and use as Bearer Token in Authorization header for all other APIs.

---

## 📋 PART 1: AUTHENTICATION (No Auth Required)

### 1. Login & Request OTP
**Endpoint:** `POST /api/auth/login`

**Headers:**
```
Content-Type: application/json
```

**Request Body:**
```json
{
  "phone": "9876543210"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543210",
    "otp_expires_at": "2026-02-26 15:15:00"
  }
}
```

---

### 2. Verify OTP & Get Bearer Token ⭐ IMPORTANT
**Endpoint:** `POST /api/auth/verify-otp`

**Headers:**
```
Content-Type: application/json
```

**Request Body:**
```json
{
  "phone": "9876543210",
  "otp": "123456"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "OTP verified successfully",
  "data": {
    "id": 1,
    "name": "Test User",
    "email": "test@example.com",
    "phone": "9876543210",
    "api_token": "abcdef123456..."
  }
}
```

**✅ COPY THE `api_token` VALUE - You'll use this for all next requests!**

---

### 3. Resend OTP
**Endpoint:** `POST /api/auth/resend-otp`

**Headers:**
```
Content-Type: application/json
```

**Request Body:**
```json
{
  "phone": "9876543210"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "OTP resent successfully",
  "data": {
    "phone": "9876543210",
    "otp_expires_at": "2026-02-26 15:20:00"
  }
}
```

---

## 🔒 HOW TO USE BEARER TOKEN FOR PROTECTED ENDPOINTS

**For ALL endpoints from #4 onwards:**
1. In Postman, go to **Headers** tab
2. Add new header:
   - **Key:** `Authorization`
   - **Value:** `Bearer YOUR_API_TOKEN_HERE`
3. Replace `YOUR_API_TOKEN_HERE` with the token from Step 2 (Verify OTP)

**Example:**
```
Authorization: Bearer abcdef123456...
```

---

## 🔒 PART 2: PROTECTED ENDPOINTS (Require Bearer Token)

### 4. Get User Profile
**Endpoint:** `GET /api/user/profile`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Test User",
    "email": "test@example.com",
    "phone": "9876543210",
    "photo_url": null,
    "created_at": "2026-02-25T10:00:00Z"
  }
}
```

---

### 5. Update User Profile
**Endpoint:** `PUT /api/user/profile`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com"
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "updated_at": "2026-02-26T10:30:00Z"
  }
}
```

---

### 6. Upload Profile Photo
**Endpoint:** `POST /api/user/profile/photo`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** (form-data)
```
Key: photo
Value: [Select image file from your computer]
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Photo uploaded successfully",
  "data": {
    "id": 1,
    "photo_path": "profile_photos/user_1.jpg",
    "photo_url": "http://localhost:8000/storage/profile_photos/user_1.jpg"
  }
}
```

---

### 7. Search Location
**Endpoint:** `GET /api/location/search?q=rohini`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Query Params:**
```
q: rohini (minimum 2 characters)
```

**Expected Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "area": "Rohini",
      "locality": "Sector 1",
      "city": "Delhi",
      "state": "Delhi"
    }
  ]
}
```

---

### 8. Get All Addresses
**Endpoint:** `GET /api/user/addresses`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "label": "Home",
      "city": "Noida",
      "state": "UP",
      "postal_code": "201301",
      "is_default": true,
      "created_at": "2026-02-25T10:00:00Z"
    }
  ]
}
```

---

### 9. Add New Address
**Endpoint:** `POST /api/user/addresses`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "label": "Home",
  "area": "Sector 1",
  "locality": "Noida",
  "city": "Noida",
  "state": "Uttar Pradesh",
  "postal_code": "201301",
  "latitude": "28.5355",
  "longitude": "77.3910",
  "address": "Pocket 25, Sector 1",
  "apartment": "A-101",
  "floor": "1",
  "building_name": "Ashiana",
  "is_default": true
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Address created successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "label": "Home",
    "city": "Noida",
    "is_default": true,
    "created_at": "2026-02-26T10:00:00Z"
  }
}
```

---

### 10. Update Address
**Endpoint:** `PUT /api/user/addresses/1`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "label": "Office",
  "city": "Delhi",
  "is_default": false
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Address updated successfully",
  "data": {
    "id": 1,
    "label": "Office",
    "city": "Delhi",
    "is_default": false,
    "updated_at": "2026-02-26T11:00:00Z"
  }
}
```

---

### 11. Delete Address
**Endpoint:** `DELETE /api/user/addresses/1`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Address deleted successfully"
}
```

---

### 12. Get All Services
**Endpoint:** `GET /api/services?page=1&limit=10&category=Cleaning`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Query Params (Optional):**
```
page: 1
limit: 10
category: Cleaning
```

**Expected Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 4,
      "name": "Sweeping & Mopping",
      "category": "Cleaning",
      "price": 299.00,
      "rating": 4.9,
      "reviews_count": 456,
      "duration": 45
    }
  ],
  "pagination": {
    "from": 1,
    "to": 10,
    "total": 12,
    "per_page": 10,
    "current_page": 1,
    "last_page": 2
  }
}
```

---

### 13. Get Service Detail
**Endpoint:** `GET /api/services/1`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Pre-Party Express Clean",
    "category": "Express",
    "description": "Quick cleaning before your party",
    "price": 499.00,
    "rating": 4.8,
    "reviews_count": 234,
    "duration": 60,
    "is_active": true
  }
}
```

---

### 14. Place Instant Booking
**Endpoint:** `POST /api/bookings/instant`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "address_id": 1,
  "coupon_code": null,
  "services": [
    {
      "service_id": 1,
      "quantity": 2
    },
    {
      "service_id": 5,
      "quantity": 1
    }
  ],
  "subtotal": 1297,
  "gst": 233.46,
  "total": 1530.46
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Instant booking created successfully",
  "data": {
    "id": 1,
    "booking_type": "instant",
    "status": "confirmed",
    "total": 1530.46,
    "created_at": "2026-02-26T10:00:00Z"
  }
}
```

---

### 15. Place Scheduled Booking
**Endpoint:** `POST /api/bookings/scheduled`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "address_id": 1,
  "scheduled_date": "2026-02-28",
  "time_slot": "2:30 PM",
  "coupon_code": "HELLO",
  "services": [
    {
      "service_id": 1,
      "quantity": 1
    }
  ],
  "subtotal": 499,
  "gst": 89.82,
  "total": 588.82
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Scheduled booking created successfully",
  "data": {
    "id": 2,
    "booking_type": "scheduled",
    "status": "pending",
    "scheduled_date": "2026-02-28",
    "time_slot": "2:30 PM",
    "total": 588.82,
    "created_at": "2026-02-26T10:00:00Z"
  }
}
```

---

### 16. Place Recurring Booking
**Endpoint:** `POST /api/bookings/recurring`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "address_id": 1,
  "selected_days": ["Monday", "Wednesday", "Friday"],
  "time_slot": "2:30 PM",
  "start_date": "2026-02-25",
  "end_date": "2026-03-25",
  "duration": "1 hr",
  "coupon_code": null,
  "services": [
    {
      "service_id": 1,
      "quantity": 1
    }
  ],
  "total_visits": 13,
  "subtotal_per_visit": 499,
  "gst_per_visit": 89.82,
  "total_per_visit": 588.82,
  "grand_total": 7654.66
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Recurring booking created successfully",
  "data": {
    "id": 3,
    "booking_type": "recurring",
    "status": "pending",
    "selected_days": ["Monday", "Wednesday", "Friday"],
    "total_visits": 13,
    "grand_total": 7654.66,
    "created_at": "2026-02-26T10:00:00Z"
  }
}
```

---

### 17. Edit Recurring Booking
**Endpoint:** `PUT /api/bookings/recurring/3`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "selected_days": ["Monday", "Wednesday", "Friday", "Saturday"],
  "time_slot": "3:00 PM",
  "total_visits": 17,
  "grand_total": 9999.94
}
```

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Recurring booking updated successfully",
  "data": {
    "id": 3,
    "selected_days": ["Monday", "Wednesday", "Friday", "Saturday"],
    "time_slot": "3:00 PM",
    "total_visits": 17,
    "grand_total": 9999.94,
    "updated_at": "2026-02-26T11:00:00Z"
  }
}
```

---

### 18. Get Bookings List
**Endpoint:** `GET /api/bookings?status=upcoming&type=one-time&page=1&limit=10`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Query Params:**
```
status: upcoming (required) or past
type: one-time (optional) or recurring
page: 1 (optional)
limit: 10 (optional)
```

**Expected Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "booking_type": "instant",
      "status": "confirmed",
      "total": 1530.46,
      "created_at": "2026-02-26T10:00:00Z"
    }
  ],
  "pagination": {
    "from": 1,
    "to": 1,
    "total": 1,
    "per_page": 10,
    "current_page": 1,
    "last_page": 1
  }
}
```

---

### 19. Cancel Booking
**Endpoint:** `DELETE /api/bookings/1`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "success": true,
  "message": "Booking cancelled successfully"
}
```

---

### 20. Get Available Coupons
**Endpoint:** `GET /api/coupons`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
```

**Request Body:** None

**Expected Response (200):**
```json
{
  "status": "success",
  "coupons": [
    {
      "id": 1,
      "code": "HELLO",
      "title": "Get Flat 75% off upto ₹50",
      "subtitle": "on your first transaction",
      "discount_type": "percentage",
      "discount_value": 75,
      "max_discount": 50,
      "terms": [
        "Applicable only for first time user",
        "Valid on minimum order of ₹200"
      ],
      "is_active": true,
      "expires_at": "2026-03-31"
    }
  ]
}
```

---

### 21. Validate & Apply Coupon
**Endpoint:** `POST /api/coupons/validate`

**Headers:**
```
Authorization: Bearer YOUR_API_TOKEN_HERE
Content-Type: application/json
```

**Request Body:**
```json
{
  "code": "HELLO",
  "order_amount": 499
}
```

**Expected Response (200):**
```json
{
  "status": "success",
  "message": "Coupon applied successfully",
  "coupon": {
    "code": "HELLO",
    "discount_type": "percentage",
    "discount_value": 75,
    "max_discount": 50,
    "final_discount": 50,
    "discounted_total": 449
  }
}
```

---

## ✅ TESTING CHECKLIST

1. ✅ POST /api/auth/login (get OTP)
2. ✅ POST /api/auth/verify-otp (get **api_token**)
3. ✅ POST /api/auth/resend-otp
4. ✅ GET /api/user/profile (use **api_token** from step 2)
5. ✅ PUT /api/user/profile
6. ✅ POST /api/user/profile/photo
7. ✅ GET /api/location/search?q=rohini
8. ✅ GET /api/user/addresses
9. ✅ POST /api/user/addresses
10. ✅ PUT /api/user/addresses/1
11. ✅ DELETE /api/user/addresses/1
12. ✅ GET /api/services
13. ✅ GET /api/services/1
14. ✅ POST /api/bookings/instant
15. ✅ POST /api/bookings/scheduled
16. ✅ POST /api/bookings/recurring
17. ✅ PUT /api/bookings/recurring/3
18. ✅ GET /api/bookings?status=upcoming
19. ✅ DELETE /api/bookings/1
20. ✅ GET /api/coupons
21. ✅ POST /api/coupons/validate

---

## 🔑 KEY POINTS FOR SUCCESS

### ✅ Bearer Token Usage
1. Get token from endpoint #2 (verify-otp)
2. Copy the `api_token` value from response
3. Add to Headers: `Authorization: Bearer api_token_here`
4. Use for all endpoints #4 to #21

### ✅ Test Data
- **Phone:** `9876543210` (any 10-digit number works)
- **OTP:** `123456` (static in development)
- **Address ID:** 1 (after creating first address)
- **Service ID:** 1-12 (pre-seeded services)
- **Coupon Code:** HELLO, WELCOME50, FLAT200, SPRING25

### ✅ Common Errors & Fixes

**401 Unauthorized:**
- Token is invalid/expired
- Copy fresh token from verify-otp response
- Add `Authorization: Bearer` prefix

**404 Not Found:**
- Resource doesn't exist
- Try with IDs that you created first

**400 Bad Request:**
- Check your request body JSON format
- Verify all required fields are present
- Date format must be YYYY-MM-DD

---

**You're all set! Start testing from endpoint #1 and work your way down.** 🚀
