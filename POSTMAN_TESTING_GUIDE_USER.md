# Pronto App — Postman Testing Guide (User APIs)
> **For Frontend Developers** | Total: 14 Categories | 55 Requests | Base URL: `http://localhost:8000`

---

## Quick Setup in Postman

1. Import `Pronto-API-Collection.postman_collection.json` into Postman
2. Go to **Collection → Variables** and set:

| Variable | Value |
|---|---|
| `base_url` | `http://localhost:8000` |
| `user_token` | *(auto-filled after login)* |
| `booking_id` | *(auto-filled after booking)* |
| `address_id` | *(auto-filled after adding address)* |
| `service_id` | *(auto-filled after listing services)* |
| `cart_item_id` | *(auto-filled after adding to cart)* |
| `member_id` | *(auto-filled after adding member)* |

3. All requests that return a token or ID have **test scripts** that save them automatically — you don't need to copy-paste.

---

## Authentication Header

All protected APIs (except auth & location) require:
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

---

## Testing Order (Step by Step)

```
01 Auth → 02 Location → 03 Profile → 04 Addresses → 05 Members →
06 Services → 07 Cart → 08 Coupons → 09 Slots →
10 Create Booking → 11 Booking Flow → 12 Payment →
13 My Bookings → 14 Rating
```

---

## 01 — Auth (User)

> Send OTP to user's phone → Verify OTP → Get token → Use token in all further APIs

---

### 1.1 Login (Send OTP)

**POST** `/api/auth/login`

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
  "phone": "9876543210",
  "phone_code": "+91"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543210",
    "otp_expires_in": 600
  }
}
```

**Error Response `422`:**
```json
{
  "success": false,
  "message": "The phone field is required."
}
```

> **Note:** OTP expiry is 600 seconds (10 minutes). In development/testing mode, OTP is `123456`.

---

### 1.2 Verify OTP *(saves `user_token` automatically)*

**POST** `/api/auth/verify-otp`

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
  "phone": "9876543210",
  "phone_code": "+91",
  "otp": "123456"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "api_token": "abc123xyz...",
    "user": {
      "id": 1,
      "name": null,
      "phone": "9876543210",
      "email": null,
      "photo_url": null,
      "is_profile_complete": false
    }
  }
}
```

**Error Response `401`:**
```json
{
  "success": false,
  "message": "Invalid or expired OTP."
}
```

> **Note:** The test script auto-saves `api_token` to the `user_token` variable. Use this token in all subsequent user APIs.

---

### 1.3 Resend OTP

**POST** `/api/auth/resend-otp`

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
  "phone": "9876543210",
  "phone_code": "+91"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "OTP resent successfully",
  "data": {
    "otp_expires_in": 600
  }
}
```

---

### 1.4 Logout

**POST** `/api/auth/logout`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

## 02 — Location

> Search locations, reverse geocode, and check if an area is serviceable. No auth required.

---

### 2.1 Search Location

**GET** `/api/location/search?q=Connaught+Place+Delhi`

**Query Params:**

| Param | Required | Example |
|---|---|---|
| `q` | Yes | `Connaught Place Delhi` |

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "place_id": "abc123",
      "name": "Connaught Place",
      "full_address": "Connaught Place, New Delhi, Delhi 110001",
      "latitude": 28.6315,
      "longitude": 77.2167
    }
  ]
}
```

---

### 2.2 Get Location by Coordinates (Reverse Geocode)

**GET** `/api/location/by-coordinates?lat=28.6139&lng=77.2090`

**Query Params:**

| Param | Required | Example |
|---|---|---|
| `lat` | Yes | `28.6139` |
| `lng` | Yes | `77.2090` |

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "address": "Rajpath, India Gate, New Delhi",
    "city": "New Delhi",
    "state": "Delhi",
    "pincode": "110001",
    "latitude": 28.6139,
    "longitude": 77.2090
  }
}
```

---

### 2.3 Check Service Area

**POST** `/api/location/check-service-area`

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
  "latitude": 28.6139,
  "longitude": 77.2090
}
```

**Success Response `200` (serviceable):**
```json
{
  "success": true,
  "data": {
    "is_serviceable": true,
    "area_name": "Delhi"
  }
}
```

**Response (not serviceable):**
```json
{
  "success": true,
  "data": {
    "is_serviceable": false,
    "area_name": null,
    "message": "We are not available in this area yet."
  }
}
```

---

### 2.4 Get All Service Areas

**GET** `/api/location/service-areas`

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    { "id": 1, "name": "Delhi", "is_active": true },
    { "id": 2, "name": "Noida", "is_active": true },
    { "id": 3, "name": "Gurgaon", "is_active": true }
  ]
}
```

---

## 03 — User Profile

> Manage the logged-in user's profile. Requires `user_token`.

---

### 3.1 Get Profile

**GET** `/api/user/profile`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Ravi Kumar",
    "phone": "9876543210",
    "phone_code": "+91",
    "email": "ravi@example.com",
    "photo_url": "http://localhost:8000/storage/photos/user_1.jpg",
    "is_profile_complete": true
  }
}
```

---

### 3.2 Update Profile

**PUT** `/api/user/profile`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "name": "Ravi Kumar",
  "email": "ravi@example.com"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 1,
    "name": "Ravi Kumar",
    "email": "ravi@example.com"
  }
}
```

---

### 3.3 Upload Profile Photo

**POST** `/api/user/profile/photo`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: multipart/form-data
```

**Body (form-data):**

| Key | Type | Value |
|---|---|---|
| `photo` | File | *(select an image file)* |

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Photo uploaded successfully",
  "data": {
    "photo_url": "http://localhost:8000/storage/photos/user_1.jpg"
  }
}
```

> **Note:** Accepted formats: jpg, jpeg, png. Max size: 2MB.

---

## 04 — Addresses

> Manage saved delivery/service addresses. Requires `user_token`.

---

### 4.1 List Addresses

**GET** `/api/user/addresses`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "label": "Home",
      "address_line1": "201, Ganpati",
      "address_line2": "Pocket 25",
      "city": "Delhi",
      "state": "Delhi",
      "pincode": "110086",
      "landmark": "Near D-1/10A Budh Vihar",
      "latitude": 28.7183,
      "longitude": 77.1025,
      "is_default": true
    }
  ]
}
```

---

### 4.2 Add Address *(saves `address_id` automatically)*

**POST** `/api/user/addresses`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "label": "Home",
  "address_line1": "201, Ganpati",
  "address_line2": "Pocket 25",
  "city": "Delhi",
  "state": "Delhi",
  "pincode": "110086",
  "landmark": "Near D-1/10A Budh Vihar",
  "latitude": 28.7183,
  "longitude": 77.1025,
  "is_default": true
}
```

**Required fields:** `address_line1`, `city`, `state`, `pincode`
**Optional fields:** `label`, `address_line2`, `landmark`, `latitude`, `longitude`, `is_default`

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Address added successfully",
  "data": {
    "id": 1,
    "label": "Home",
    "address_line1": "201, Ganpati",
    "city": "Delhi",
    "is_default": true
  }
}
```

---

### 4.3 Get Single Address

**GET** `/api/user/addresses/{{address_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "label": "Home",
    "address_line1": "201, Ganpati",
    "address_line2": "Pocket 25",
    "city": "Delhi",
    "state": "Delhi",
    "pincode": "110086",
    "landmark": "Near D-1/10A Budh Vihar",
    "latitude": 28.7183,
    "longitude": 77.1025,
    "is_default": true
  }
}
```

---

### 4.4 Update Address

**PUT** `/api/user/addresses/{{address_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "label": "Home",
  "address_line1": "203, Ganpati Updated",
  "city": "Delhi",
  "state": "Delhi",
  "pincode": "110086"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Address updated successfully",
  "data": {
    "id": 1,
    "address_line1": "203, Ganpati Updated"
  }
}
```

---

### 4.5 Delete Address

**DELETE** `/api/user/addresses/{{address_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Address deleted successfully"
}
```

---

## 05 — Members (Book for Someone)

> Save friends/relatives so you can book a service on their behalf. Requires `user_token`.

---

### 5.1 List Members

**GET** `/api/user/members`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Priya Sharma",
      "phone": "9123456789",
      "phone_code": "+91",
      "relationship": "spouse"
    }
  ]
}
```

---

### 5.2 Add Member *(saves `member_id` automatically)*

**POST** `/api/user/members`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "name": "Priya Sharma",
  "phone": "9123456789",
  "phone_code": "+91",
  "relationship": "spouse"
}
```

**Relationship options:** `friend` | `relative` | `parent` | `child` | `spouse` | `other`

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Member added successfully",
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "phone": "9123456789",
    "relationship": "spouse"
  }
}
```

---

### 5.3 Get Single Member

**GET** `/api/user/members/{{member_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "phone": "9123456789",
    "phone_code": "+91",
    "relationship": "spouse"
  }
}
```

---

### 5.4 Update Member

**PUT** `/api/user/members/{{member_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "name": "Priya Kumar",
  "phone": "9123456789",
  "phone_code": "+91",
  "relationship": "spouse"
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Member updated successfully",
  "data": {
    "id": 1,
    "name": "Priya Kumar"
  }
}
```

---

### 5.5 Delete Member

**DELETE** `/api/user/members/{{member_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Member deleted successfully"
}
```

---

## 06 — Services

> Browse the service catalog. Requires `user_token`.

---

### 6.1 List All Services *(saves `service_id` automatically)*

**GET** `/api/services`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Deep Cleaning",
      "category": "Cleaning",
      "description": "Complete home deep cleaning service",
      "base_price": 450,
      "rating": 4.8,
      "total_bookings": 1200,
      "image_url": "http://localhost:8000/storage/services/deep_cleaning.jpg"
    },
    {
      "id": 2,
      "name": "Utensils Cleaning",
      "category": "Cleaning",
      "base_price": 49,
      "rating": 4.6,
      "total_bookings": 3500
    }
  ]
}
```

---

### 6.2 Get Service Details

**GET** `/api/services/{{service_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Deep Cleaning",
    "category": "Cleaning",
    "description": "Professional deep cleaning for your entire home.",
    "base_price": 450,
    "rating": 4.8,
    "total_bookings": 1200,
    "includes": [
      "Mopping all floors",
      "Dusting furniture",
      "Bathroom & toilet cleaning",
      "Kitchen cleaning",
      "Window cleaning"
    ],
    "does_not_include": [
      "Laundry",
      "Dishwashing",
      "Pest control"
    ],
    "how_its_done": [
      "Partner arrives and inspects the area",
      "Provides list of supplies needed",
      "Cleans room by room systematically",
      "Does a final walkthrough with you"
    ]
  }
}
```

---

### 6.3 Get Service Durations & Pricing

**GET** `/api/services/{{service_id}}/durations`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    { "duration": "1 hr", "price": 249, "recommended_for": "1 BHK" },
    { "duration": "2 hr", "price": 449, "recommended_for": "2 BHK" },
    { "duration": "3 hr", "price": 649, "recommended_for": "3 BHK" },
    { "duration": "4 hr", "price": 849, "recommended_for": "4 BHK or Villa" }
  ]
}
```

---

## 07 — Cart

> Add services to your cart before placing a booking. Requires `user_token`.

---

### 7.1 View Cart

**GET** `/api/cart`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "items": [
      {
        "id": 1,
        "service_id": 1,
        "service_name": "Deep Cleaning",
        "price": 450,
        "quantity": 1,
        "line_total": 450
      }
    ],
    "subtotal": 450,
    "gst": 81.00,
    "total": 531.00
  }
}
```

**Empty Cart Response `200`:**
```json
{
  "success": true,
  "data": {
    "items": [],
    "subtotal": 0,
    "gst": 0,
    "total": 0
  }
}
```

---

### 7.2 Add to Cart *(saves `cart_item_id` automatically)*

**POST** `/api/cart/add`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "service_id": 1,
  "quantity": 1
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Service added to cart",
  "data": {
    "id": 1,
    "service_id": 1,
    "service_name": "Deep Cleaning",
    "quantity": 1,
    "price": 450
  }
}
```

---

### 7.3 Update Cart Item Quantity

**PUT** `/api/cart/{{cart_item_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "quantity": 2
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Cart updated",
  "data": {
    "id": 1,
    "quantity": 2,
    "line_total": 900
  }
}
```

---

### 7.4 Remove Cart Item

**DELETE** `/api/cart/{{cart_item_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Item removed from cart"
}
```

---

### 7.5 Clear Entire Cart

**POST** `/api/cart/clear`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Body:**
```json
{}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Cart cleared successfully"
}
```

---

## 08 — Coupons

> Browse available discounts and validate a coupon before checkout. Requires `user_token`.

---

### 8.1 List Available Coupons

**GET** `/api/coupons`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "code": "PRONTO10",
      "description": "Get 10% off on your order",
      "discount_type": "percentage",
      "discount_value": 10,
      "min_order_amount": 200,
      "max_discount_amount": 100,
      "expires_at": "2026-04-30"
    },
    {
      "id": 2,
      "code": "FLAT50",
      "description": "Flat ₹50 off",
      "discount_type": "fixed",
      "discount_value": 50,
      "min_order_amount": 300,
      "max_discount_amount": 50
    }
  ]
}
```

---

### 8.2 Validate Coupon

**POST** `/api/coupons/validate`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "code": "PRONTO10",
  "order_amount": 450
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "code": "PRONTO10",
    "discount_type": "percentage",
    "discount_value": 10,
    "discount_amount": 45,
    "final_amount": 405
  }
}
```

**Error Response `400` (invalid coupon):**
```json
{
  "success": false,
  "message": "Invalid or expired coupon code."
}
```

**Error Response `400` (min order not met):**
```json
{
  "success": false,
  "message": "Minimum order amount of ₹200 required for this coupon."
}
```

---

## 09 — Booking Slots

> Check which dates and time slots are available before scheduling. Requires `user_token`.

---

### 9.1 Get Available Time Slots

**GET** `/api/bookings/available-slots?date=2026-03-10&service_id=1`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Query Params:**

| Param | Required | Example |
|---|---|---|
| `date` | Yes | `2026-03-10` |
| `service_id` | No | `1` |

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "date": "2026-03-10",
    "available_slots": [
      "9:00 AM",
      "11:00 AM",
      "1:00 PM",
      "3:00 PM",
      "5:00 PM",
      "7:30 PM"
    ],
    "booked_slots": [
      "10:00 AM"
    ]
  }
}
```

---

### 9.2 Get Available Dates

**GET** `/api/bookings/available-dates?month=2026-03&service_id=1`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Query Params:**

| Param | Required | Example |
|---|---|---|
| `month` | Yes | `2026-03` |
| `service_id` | No | `1` |

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "month": "2026-03",
    "available_dates": [
      "2026-03-08",
      "2026-03-09",
      "2026-03-10",
      "2026-03-11"
    ]
  }
}
```

---

## 10 — Create Bookings

> Three types: Instant, Scheduled, Recurring. All save `booking_id` automatically. Requires `user_token`.

---

### 10.1 Create Instant Booking *(saves `booking_id` automatically)*

> Service starts as soon as possible (within 1–2 hours).

**POST** `/api/bookings/instant`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "address_id": 1,
  "services": [
    { "service_id": 1, "quantity": 1 }
  ],
  "subtotal": 450,
  "gst": 81,
  "total": 531,
  "coupon_code": null,
  "booked_for_member_id": null
}
```

> Set `booked_for_member_id` to a member's ID to book for someone else. Leave `null` to book for yourself.

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Booking created successfully",
  "data": {
    "id": 1,
    "booking_type": "instant",
    "status": "pending",
    "address": {
      "label": "Home",
      "address_line1": "201, Ganpati",
      "city": "Delhi"
    },
    "services": [
      { "name": "Deep Cleaning", "quantity": 1, "price": 450 }
    ],
    "subtotal": 450,
    "gst": 81,
    "total": 531,
    "booked_for": null,
    "created_at": "2026-03-07 19:30:00"
  }
}
```

---

### 10.2 Create Scheduled Booking *(saves `booking_id` automatically)*

> Book for a specific future date and time slot.

**POST** `/api/bookings/scheduled`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "address_id": 1,
  "services": [
    { "service_id": 1, "quantity": 1 }
  ],
  "scheduled_date": "2026-03-10",
  "time_slot": "7:30 PM",
  "subtotal": 450,
  "gst": 81,
  "total": 531,
  "coupon_code": null,
  "booked_for_member_id": null
}
```

**Extra required fields (vs instant):** `scheduled_date` (YYYY-MM-DD), `time_slot`

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Booking scheduled successfully",
  "data": {
    "id": 2,
    "booking_type": "scheduled",
    "status": "pending",
    "scheduled_date": "2026-03-10",
    "time_slot": "7:30 PM",
    "total": 531
  }
}
```

---

### 10.3 Create Recurring Booking *(saves `booking_id` automatically)*

> Repeat service on selected days of the week within a date range.

**POST** `/api/bookings/recurring`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "address_id": 1,
  "services": [
    { "service_id": 1, "quantity": 1 }
  ],
  "selected_days": ["Monday", "Wednesday", "Friday"],
  "start_date": "2026-03-10",
  "end_date": "2026-04-10",
  "time_slot": "9:00 AM",
  "duration": "2 hr",
  "subtotal_per_visit": 450,
  "gst_per_visit": 81,
  "total_per_visit": 531,
  "grand_total": 5310,
  "booked_for_member_id": null
}
```

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Recurring booking created",
  "data": {
    "id": 3,
    "booking_type": "recurring",
    "status": "pending",
    "selected_days": ["Monday", "Wednesday", "Friday"],
    "start_date": "2026-03-10",
    "end_date": "2026-04-10",
    "time_slot": "9:00 AM",
    "visits": 14,
    "total_per_visit": 531,
    "grand_total": 5310
  }
}
```

---

### 10.4 Book for a Member

> Same as Instant Booking but with `booked_for_member_id` set. A WhatsApp notification is sent to the member's phone.

**POST** `/api/bookings/instant`

**Body:**
```json
{
  "address_id": 1,
  "services": [
    { "service_id": 1, "quantity": 1 }
  ],
  "subtotal": 450,
  "gst": 81,
  "total": 531,
  "booked_for_member_id": 1
}
```

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Booking created for Priya Sharma",
  "data": {
    "id": 4,
    "booking_type": "instant",
    "status": "pending",
    "booked_for": {
      "id": 1,
      "name": "Priya Sharma",
      "relationship": "spouse"
    }
  }
}
```

---

## 11 — Booking Flow (After Book Now)

> The real-time lifecycle after a booking is placed. Run these in order.

**Status Flow:**
```
pending → finding → accepted → in_progress → completed
                                    ↓
                               (cancelled)
```

---

### 11.1 Find Nearby Partner *(Step 1)*

**POST** `/api/bookings/{{booking_id}}/find-partner`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "status": "finding",
    "message": "Searching for nearby partners...",
    "nearby_partners_count": 3,
    "nearby_partners": [
      {
        "id": 1,
        "name": "Sunita Sharma",
        "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
        "rating": 4.8,
        "distance_km": 1.2,
        "eta_minutes": 10
      }
    ]
  }
}
```

---

### 11.2 Poll Booking Status *(Step 2 — call every 5 seconds)*

**GET** `/api/bookings/{{booking_id}}/status`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Response when `finding`:**
```json
{
  "success": true,
  "data": {
    "status": "finding",
    "message": "Looking for a nearby partner..."
  }
}
```

**Response when `accepted`:**
```json
{
  "success": true,
  "data": {
    "status": "accepted",
    "start_pin": "5425",
    "partner": {
      "id": 1,
      "name": "Sunita Sharma",
      "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
      "rating": 4.8,
      "phone": "9999988888",
      "current_latitude": 28.7150,
      "current_longitude": 77.1030,
      "eta_minutes": 8
    }
  }
}
```

> **Important:** When status is `accepted`, show the `start_pin` to the user. The maid will enter this PIN to start the service.

**Response when `in_progress`:**
```json
{
  "success": true,
  "data": {
    "status": "in_progress",
    "service_started_at": "2026-03-07 19:45:00",
    "partner": {
      "name": "Sunita Sharma"
    }
  }
}
```

**Response when `completed`:**
```json
{
  "success": true,
  "data": {
    "status": "completed",
    "service_completed_at": "2026-03-07 21:45:00",
    "total_payable": 561
  }
}
```

---

### 11.3 Track Partner Location *(Step 3)*

> Only works when status is `accepted` or `in_progress`.

**GET** `/api/bookings/{{booking_id}}/track`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "partner": {
      "name": "Sunita Sharma",
      "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
      "current_latitude": 28.7145,
      "current_longitude": 77.1028,
      "last_updated": "2026-03-07 19:38:00"
    },
    "destination": {
      "latitude": 28.7183,
      "longitude": 77.1025,
      "address": "201, Ganpati, Pocket 25, Delhi"
    },
    "distance_km": 0.5,
    "eta_minutes": 3
  }
}
```

**Error Response `400` (wrong status):**
```json
{
  "success": false,
  "message": "Partner tracking is only available after booking is accepted."
}
```

---

### 11.4 Add Tip (Optional)

**POST** `/api/bookings/{{booking_id}}/tip`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "tip_amount": 20
}
```

> `tip_amount` options (from Figma): `0`, `10`, `20`, `30` or any custom amount. Range: 0–500.

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "subtotal": 450,
    "gst": 81,
    "platform_fee": 10,
    "tip_amount": 20,
    "total_payable": 561
  }
}
```

---

### 11.5 Cancel Booking

**POST** `/api/bookings/{{booking_id}}/cancel`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body (predefined reason):**
```json
{
  "reason": "change_of_plans",
  "description": null
}
```

**Body (custom reason):**
```json
{
  "reason": "other",
  "description": "I had a family emergency and cannot receive service today."
}
```

**Reason options:**

| Value | Label |
|---|---|
| `change_of_plans` | Change of Plans |
| `booked_by_mistake` | Booked by Mistake |
| `maid_arriving_late` | Maid is arriving too late |
| `no_longer_need_service` | No longer need the service |
| `found_another_service` | Found another service |
| `price_related_issue` | Price related issue |
| `other` | Other *(description required, min 10 chars)* |

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Booking cancelled successfully",
  "data": {
    "booking_id": 1,
    "status": "cancelled",
    "cancellation_reason": "change_of_plans"
  }
}
```

**Error Response `400` (already in_progress):**
```json
{
  "success": false,
  "message": "Cannot cancel a booking that is already in progress."
}
```

---

## 12 — Payment (Razorpay + Cash)

> 3-step Razorpay flow for UPI/Card. For cash, use the direct endpoint.

---

### 12.1 Create Razorpay Order (UPI / Card) *(Step 1)*

**POST** `/api/bookings/{{booking_id}}/payment/create-order`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "tip_amount": 20
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "razorpay_order_id": "order_OxxxxxxXXXXXX",
    "razorpay_key_id": "rzp_test_XXXXXXXXXX",
    "amount_paise": 56100,
    "currency": "INR",
    "prefill": {
      "name": "Ravi Kumar",
      "contact": "9876543210"
    },
    "payment_summary": {
      "service_charge": 450,
      "gst": 81,
      "platform_fee": 10,
      "tip": 20,
      "total_payable": 561
    }
  }
}
```

> **Frontend usage:**
> ```js
> const rzp = new Razorpay({
>   key: data.razorpay_key_id,
>   order_id: data.razorpay_order_id,
>   amount: data.amount_paise,
>   currency: 'INR',
>   prefill: data.prefill,
>   handler: (response) => {
>     // call verify endpoint with response
>   }
> });
> rzp.open();
> ```

---

### 12.2 Verify Payment & Complete Booking *(Step 2)*

> Called after user completes payment in Razorpay Checkout. Backend verifies the HMAC SHA256 signature.

**POST** `/api/bookings/{{booking_id}}/payment/verify`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "razorpay_order_id": "order_OxxxxxxXXXXXX",
  "razorpay_payment_id": "pay_OxxxxxxXXXXXX",
  "razorpay_signature": "HMAC_SIGNATURE_FROM_RAZORPAY_CALLBACK",
  "payment_method": "upi"
}
```

**`payment_method` options:** `upi` | `card` | `netbanking` | `wallet`

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Payment successful! Booking completed.",
  "data": {
    "booking_id": 1,
    "status": "completed",
    "payment_status": "paid",
    "payment_method": "upi",
    "payment_summary": {
      "service_charge": 450,
      "gst": 81,
      "platform_fee": 10,
      "tip": 20,
      "total_paid": 561
    },
    "partner": {
      "name": "Sunita Sharma",
      "new_avg_rating": 4.8
    }
  }
}
```

**Error Response `400` (invalid signature):**
```json
{
  "success": false,
  "message": "Payment verification failed. Invalid signature."
}
```

---

### 12.3 Pay by Cash

> For cash payments — partner collects cash directly from customer.

**POST** `/api/bookings/{{booking_id}}/payment/cash`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "tip_amount": 10
}
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Cash payment recorded. Booking completed.",
  "data": {
    "payment_status": "paid",
    "payment_method": "cash",
    "payment_summary": {
      "service_charge": 450,
      "gst": 81,
      "platform_fee": 10,
      "tip": 10,
      "total_paid": 551
    }
  }
}
```

---

## 13 — My Bookings (Booking List)

> The Bookings tab in the app. Filter by booking type and status. Requires `user_token`.

---

### Query Parameters for All List APIs

| Param | Options | Description |
|---|---|---|
| `booking_type` | `all` / `instant` / `scheduled` / `recurring` | Filter by booking type |
| `status_group` | `all` / `ongoing` / `completed` / `cancelled` | Filter by status group |

**Status grouping:**
- `ongoing` → includes statuses: `pending`, `finding`, `accepted`, `in_progress`
- `completed` → status: `completed`
- `cancelled` → status: `cancelled`

---

### 13.1 All Bookings

**GET** `/api/bookings`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "booking_type": "instant",
      "status": "in_progress",
      "status_label": "Ongoing",
      "service_label": "Deep Cleaning",
      "display_date": "2026-03-07",
      "time_slot": "7:30 PM",
      "total": 531,
      "address": "201, Ganpati, Delhi",
      "partner": {
        "name": "Sunita Sharma",
        "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
        "rating": 4.8
      },
      "is_rated": false,
      "actions": ["cancel", "track_partner"]
    },
    {
      "id": 2,
      "booking_type": "scheduled",
      "status": "completed",
      "status_label": "Completed",
      "service_label": "Utensils Cleaning",
      "display_date": "2026-03-05",
      "time_slot": "9:00 AM",
      "total": 57,
      "partner": {
        "name": "Meena Devi",
        "rating": 4.5
      },
      "is_rated": true,
      "actions": ["book_again"]
    }
  ]
}
```

**Action values and their meaning:**

| Action | Show when | What it does |
|---|---|---|
| `cancel` | `pending`, `finding`, `accepted` | Opens cancel flow |
| `track_partner` | `accepted`, `in_progress` | Opens map tracking screen |
| `rate` | `completed` + not rated | Opens rating popup |
| `book_again` | `completed` or `cancelled` | Pre-fills new booking |

---

### 13.2 Instant Bookings Only

**GET** `/api/bookings?booking_type=instant`

*Same response structure as 13.1*

---

### 13.3 Scheduled Bookings Only

**GET** `/api/bookings?booking_type=scheduled`

*Same response structure as 13.1*

---

### 13.4 Recurring Bookings Only

**GET** `/api/bookings?booking_type=recurring`

*Same response structure as 13.1*

---

### 13.5 Ongoing Bookings Only

**GET** `/api/bookings?status_group=ongoing`

*Same response structure as 13.1 — only shows pending/finding/accepted/in_progress*

---

### 13.6 Completed Bookings Only

**GET** `/api/bookings?status_group=completed`

*Same response structure as 13.1 — actions include `rate` and `book_again`*

---

### 13.7 Get Booking Details

**GET** `/api/bookings/{{booking_id}}`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "booking_type": "instant",
    "status": "completed",
    "address": {
      "label": "Home",
      "address_line1": "201, Ganpati",
      "city": "Delhi",
      "state": "Delhi",
      "pincode": "110086"
    },
    "services": [
      { "name": "Deep Cleaning", "quantity": 1, "price": 450 }
    ],
    "partner": {
      "name": "Sunita Sharma",
      "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
      "rating": 4.8,
      "phone": "9999988888"
    },
    "subtotal": 450,
    "gst": 81,
    "platform_fee": 10,
    "tip_amount": 20,
    "total": 561,
    "payment_method": "upi",
    "payment_status": "paid",
    "service_started_at": "2026-03-07 19:45:00",
    "service_completed_at": "2026-03-07 21:45:00",
    "is_rated": false
  }
}
```

---

### 13.8 Book Again (Pre-fill Data)

**GET** `/api/bookings/{{booking_id}}/book-again`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "booking_type": "instant",
    "address_id": 1,
    "address": {
      "label": "Home",
      "address_line1": "201, Ganpati, Delhi"
    },
    "services": [
      {
        "service_id": 1,
        "name": "Deep Cleaning",
        "quantity": 1,
        "price": 450
      }
    ],
    "subtotal": 450,
    "gst": 81,
    "total": 531
  }
}
```

> **Frontend:** Use this data to pre-fill the booking form so the user can confirm and book again in 1 tap.

---

## 14 — Rating

> Rate the maid (partner) after a service is completed. This is the rating popup visible in Figma.

---

### 14.1 Get Rating Popup Info

> Call this when user taps the **Rate** button on the bookings list or booking detail screen.

**GET** `/api/bookings/{{booking_id}}/rate-info`

**Headers:**
```
Authorization: Bearer {{user_token}}
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "booking_id": 1,
    "is_rated": false,
    "display_datetime": "Today at 7:30 PM",
    "address": "201, Ganpati, Pocket 25, Near D-1/10A Budh Vihar",
    "partner": {
      "name": "Sunita Sharma",
      "photo_url": "http://localhost:8000/storage/partners/sunita.jpg",
      "current_avg_rating": 4.8
    },
    "services": [
      "Deep Cleaning"
    ]
  }
}
```

**Response when already rated:**
```json
{
  "success": true,
  "data": {
    "booking_id": 1,
    "is_rated": true,
    "rating_given": 5,
    "review_given": "Excellent service!",
    "rated_at": "2026-03-07 22:00:00"
  }
}
```

---

### 14.2 Submit Rating

**POST** `/api/bookings/{{booking_id}}/rate`

**Headers:**
```
Authorization: Bearer {{user_token}}
Content-Type: application/json
```

**Body:**
```json
{
  "rating": 5,
  "review": "Excellent service! Very professional and thorough."
}
```

**Fields:**
- `rating` — required, integer, 1–5
- `review` — optional, string

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Thank you for your rating!",
  "data": {
    "rating_given": 5,
    "review": "Excellent service! Very professional and thorough.",
    "partner": {
      "name": "Sunita Sharma",
      "new_avg_rating": 4.9
    }
  }
}
```

**Error Response `400` (booking not completed):**
```json
{
  "success": false,
  "message": "You can only rate a completed booking."
}
```

**Error Response `400` (already rated):**
```json
{
  "success": false,
  "message": "You have already rated this booking."
}
```

---

## Common Error Responses

| HTTP Code | Meaning | Example Response |
|---|---|---|
| `401` | Unauthenticated | `{ "success": false, "message": "Unauthenticated." }` |
| `403` | Forbidden (not your resource) | `{ "success": false, "message": "Access denied." }` |
| `404` | Not found | `{ "success": false, "message": "Booking not found." }` |
| `422` | Validation error | `{ "success": false, "message": "The phone field is required.", "errors": { "phone": ["required"] } }` |
| `500` | Server error | `{ "success": false, "message": "Something went wrong." }` |

---

## Full Booking Lifecycle — Quick Reference

```
1.  POST /api/auth/login                          → Send OTP
2.  POST /api/auth/verify-otp                     → Get user_token ✅
3.  GET  /api/services                            → Get service_id ✅
4.  POST /api/user/addresses                      → Get address_id ✅
5.  POST /api/cart/add                            → Add services to cart
6.  POST /api/coupons/validate                    → Validate discount (optional)
7.  POST /api/bookings/instant                    → Create booking, Get booking_id ✅
8.  POST /api/bookings/{id}/find-partner          → Start partner search
9.  GET  /api/bookings/{id}/status      (poll)    → Wait for "accepted"
10. GET  /api/bookings/{id}/track                 → Show map with partner location
11. POST /api/bookings/{id}/tip                   → Add tip (optional)
12. POST /api/bookings/{id}/payment/create-order  → Create Razorpay order
     OR
    POST /api/bookings/{id}/payment/cash          → Pay by cash
13. POST /api/bookings/{id}/payment/verify        → Confirm Razorpay payment
14. POST /api/bookings/{id}/rate                  → Rate the service ⭐
```

---

*Generated for Pronto App — March 2026*
