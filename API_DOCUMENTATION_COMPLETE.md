# Pronto API Documentation - Admin & Partner APIs
**Version:** 1.0 | **Last Updated:** March 16, 2026

---

## Table of Contents
1. [Admin API (56 Endpoints)](#admin-api)
2. [Partner/Maid API (~30 Endpoints)](#partner-api)

---

# ADMIN API

**Base URL:** `http://localhost:8000/api/admin`  
**Authentication:** Bearer Token  
**Response Format:** JSON

---

## 1. AUTHENTICATION (2 Endpoints)

### 1.1 Admin Login
**Endpoint:** `POST /admin/auth/login`

**Request:**
```json
{
  "email": "admin@pronto.local",
  "password": "password123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Admin User",
    "email": "admin@pronto.local",
    "role": "Super Admin",
    "permissions": ["*"],
    "api_token": "admin_ey1234567890abcdefghijklmnopqrstuvwxyz1234567890abc",
    "is_active": true,
    "created_at": "2026-03-16 10:00:00"
  }
}
```

**Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Invalid email or password"
}
```

---

### 1.2 Admin Logout
**Endpoint:** `POST /admin/auth/logout`

**Headers:**
```
Authorization: Bearer admin_ey1234567890abcdefghijklmnopqrstuvwxyz1234567890abc
Content-Type: application/json
```

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

## 2. ADMIN ACCOUNTS (4 Endpoints)

### 2.1 List All Admin Accounts
**Endpoint:** `GET /admin/accounts`

**Query Parameters:**
```
?page=1&limit=20&role=Manager&status=active&sort_by=created_at
```

**Headers:**
```
Authorization: Bearer admin_{token}
Content-Type: application/json
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Admin Manager",
      "email": "manager@pronto.local",
      "role": "Manager",
      "status": "active",
      "created_at": "2026-03-16 10:00:00"
    },
    {
      "id": 2,
      "name": "Support Agent",
      "email": "support@pronto.local",
      "role": "Support Agent",
      "status": "active",
      "created_at": "2026-03-16 10:30:00"
    }
  ],
  "pagination": {
    "total": 5,
    "per_page": 20,
    "current_page": 1
  }
}
```

---

### 2.2 Create New Admin
**Endpoint:** `POST /admin/accounts`

**Headers:**
```
Authorization: Bearer admin_{token}
Content-Type: application/json
```

**Request:**
```json
{
  "name": "New Manager",
  "email": "newmanager@pronto.local",
  "password": "SecurePassword123",
  "role": "Manager",
  "permissions": ["view_users", "edit_bookings", "view_payments"]
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "name": "New Manager",
    "email": "newmanager@pronto.local",
    "role": "Manager",
    "permissions": ["view_users", "edit_bookings", "view_payments"],
    "is_active": true,
    "created_at": "2026-03-16 11:00:00"
  }
}
```

---

### 2.3 Update Admin Account
**Endpoint:** `PUT /admin/accounts/{id}`

**Headers:**
```
Authorization: Bearer admin_{token}
Content-Type: application/json
```

**Request:**
```json
{
  "name": "Updated Manager Name",
  "role": "Manager",
  "status": "active",
  "permissions": ["view_users", "edit_bookings"]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "name": "Updated Manager Name",
    "role": "Manager",
    "status": "active",
    "updated_at": "2026-03-16 11:30:00"
  }
}
```

---

### 2.4 Delete Admin Account
**Endpoint:** `DELETE /admin/accounts/{id}`

**Headers:**
```
Authorization: Bearer admin_{token}
Content-Type: application/json
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Admin account deleted successfully"
}
```

---

## 3. USER MANAGEMENT (6 Endpoints)

### 3.1 List All Users
**Endpoint:** `GET /admin/users`

**Query Parameters:**
```
?page=1&limit=20&search=john&status=active&sort_by=created_at
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "phone": "9876543210",
      "email": "john@example.com",
      "total_bookings": 5,
      "status": "active",
      "is_blocked": false,
      "created_at": "2026-01-15 10:00:00"
    },
    {
      "id": 2,
      "name": "Jane Smith",
      "phone": "9876543211",
      "email": "jane@example.com",
      "total_bookings": 12,
      "status": "active",
      "is_blocked": false,
      "created_at": "2026-01-20 10:00:00"
    }
  ],
  "pagination": {
    "total": 150,
    "per_page": 20,
    "current_page": 1
  }
}
```

---

### 3.2 Get User Profile
**Endpoint:** `GET /admin/users/{user_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "phone": "9876543210",
    "email": "john@example.com",
    "gender": "male",
    "photo_url": "https://example.com/photo.jpg",
    "total_bookings": 5,
    "total_spent": 2500.50,
    "status": "active",
    "addresses_count": 3,
    "created_at": "2026-01-15 10:00:00"
  }
}
```

---

### 3.3 Get User Bookings
**Endpoint:** `GET /admin/users/{user_id}/bookings`

**Query Parameters:**
```
?status=completed&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "booking_type": "instant",
      "status": "completed",
      "total": 500,
      "scheduled_date": "2026-03-10",
      "created_at": "2026-03-10 10:00:00"
    },
    {
      "id": 102,
      "booking_type": "scheduled",
      "status": "completed",
      "total": 750,
      "scheduled_date": "2026-03-12",
      "created_at": "2026-03-12 10:00:00"
    }
  ],
  "pagination": {
    "total": 5,
    "current_page": 1
  }
}
```

---

### 3.4 Get User Payments
**Endpoint:** `GET /admin/users/{user_id}/payments`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "booking_id": 101,
      "amount": 500,
      "payment_method": "upi",
      "status": "paid",
      "date": "2026-03-10 10:30:00"
    },
    {
      "booking_id": 102,
      "amount": 750,
      "payment_method": "card",
      "status": "paid",
      "date": "2026-03-12 11:00:00"
    }
  ]
}
```

---

### 3.5 Toggle Block User
**Endpoint:** `PUT /admin/users/{user_id}/toggle-block`

**Request:**
```json
{
  "blocked": true
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "status": "blocked"
  }
}
```

---

### 3.6 Delete User Account
**Endpoint:** `DELETE /admin/users/{user_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "User deleted successfully"
}
```

---

## 4. MAID MANAGEMENT (6 Endpoints)

### 4.1 List All Maids
**Endpoint:** `GET /admin/maids`

**Query Parameters:**
```
?page=1&limit=20&search=priya&status=verified&sort_by=rating
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220",
      "rating": 4.8,
      "reviews_count": 25,
      "total_jobs": 45,
      "is_verified": true,
      "status": "active",
      "created_at": "2026-02-01 10:00:00"
    },
    {
      "id": 2,
      "name": "Anjali Patel",
      "phone": "9876543221",
      "rating": 4.6,
      "reviews_count": 18,
      "total_jobs": 32,
      "is_verified": true,
      "status": "active",
      "created_at": "2026-02-05 10:00:00"
    }
  ],
  "pagination": {
    "total": 50,
    "current_page": 1
  }
}
```

---

### 4.2 Get Maid Profile
**Endpoint:** `GET /admin/maids/{maid_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "phone": "9876543220",
    "gender": "female",
    "age": 28,
    "experience": 5,
    "rating": 4.8,
    "reviews_count": 25,
    "total_jobs": 45,
    "photo_url": "https://example.com/maid.jpg",
    "is_verified": true,
    "is_professional_complete": true,
    "status": "active",
    "created_at": "2026-02-01 10:00:00"
  }
}
```

---

### 4.3 Get Maid Bookings
**Endpoint:** `GET /admin/maids/{maid_id}/bookings`

**Query Parameters:**
```
?status=completed&date_from=2026-03-01&date_to=2026-03-16&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "status": "completed",
      "total": 500,
      "scheduled_date": "2026-03-10",
      "created_at": "2026-03-10 10:00:00"
    }
  ],
  "pagination": {
    "total": 8,
    "current_page": 1
  }
}
```

---

### 4.4 Update Maid Status
**Endpoint:** `PUT /admin/maids/{maid_id}`

**Request:**
```json
{
  "status": "active",
  "skills": ["cleaning", "cooking", "childcare"],
  "reason_for_suspension": null
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "active"
  }
}
```

---

### 4.5 Get Maid Earnings
**Endpoint:** `GET /admin/maids/{maid_id}/earnings`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "maid_id": 1,
    "period_from": "2026-03-01",
    "period_to": "2026-03-16",
    "total_earnings": 5500.00,
    "currency": "₹"
  }
}
```

---

### 4.6 Verify Maid Documents
**Endpoint:** `PUT /admin/maids/{maid_id}/verify-documents`

**Request:**
```json
{
  "document_type": "aadhar",
  "verified": true,
  "notes": "Document verified successfully"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "is_verified": true
  }
}
```

---

## 5. BOOKING MANAGEMENT (7 Endpoints)

### 5.1 List All Bookings
**Endpoint:** `GET /admin/bookings`

**Query Parameters:**
```
?page=1&limit=20&status=completed&date_from=2026-03-01&date_to=2026-03-16&sort_by=created_at
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "maid_name": "Priya Sharma",
      "status": "completed",
      "total": 500,
      "scheduled_date": "2026-03-10 14:00",
      "created_at": "2026-03-10 10:00:00"
    },
    {
      "id": 102,
      "customer_name": "Jane Smith",
      "maid_name": "Anjali Patel",
      "status": "completed",
      "total": 750,
      "scheduled_date": "2026-03-12 10:00",
      "created_at": "2026-03-12 09:00:00"
    }
  ],
  "pagination": {
    "total": 200,
    "current_page": 1
  }
}
```

---

### 5.2 Get Booking Details
**Endpoint:** `GET /admin/bookings/{booking_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 101,
    "booking_type": "scheduled",
    "status": "completed",
    "customer": {
      "id": 1,
      "name": "John Doe",
      "phone": "9876543210"
    },
    "maid": {
      "id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220"
    },
    "address": "123 Main Street, Mumbai",
    "scheduled_date": "2026-03-10 14:00",
    "total": 500,
    "payment_status": "paid",
    "created_at": "2026-03-10 10:00:00"
  }
}
```

---

### 5.3 Cancel Booking
**Endpoint:** `PUT /admin/bookings/{booking_id}/cancel`

**Request:**
```json
{
  "reason": "Customer requested cancellation",
  "refund_percentage": 100
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "status": "cancelled"
  }
}
```

---

### 5.4 Reassign Booking
**Endpoint:** `PUT /admin/bookings/{booking_id}/reassign`

**Request:**
```json
{
  "partner_id": 2
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "new_maid_id": 2,
    "new_maid_name": "Anjali Patel"
  }
}
```

---

### 5.5 Complete Booking
**Endpoint:** `PUT /admin/bookings/{booking_id}/complete`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "status": "completed"
  }
}
```

---

### 5.6 Get Booking History
**Endpoint:** `GET /admin/bookings/history`

**Query Parameters:**
```
?user_id=1&partner_id=2&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "status": "completed",
      "total": 500,
      "date": "2026-03-10"
    },
    {
      "id": 102,
      "status": "completed",
      "total": 750,
      "date": "2026-03-12"
    }
  ],
  "pagination": {
    "total": 15,
    "current_page": 1
  }
}
```

---

### 5.7 Get Booking Analytics
**Endpoint:** `GET /admin/bookings/analytics`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "period_from": "2026-03-01",
    "period_to": "2026-03-16",
    "total_bookings": 150,
    "completed_bookings": 140,
    "cancelled_bookings": 10,
    "total_revenue": 85000.00,
    "completion_rate": 93.33
  }
}
```

---

## 6. PAYMENT MANAGEMENT (5 Endpoints)

### 6.1 List All Payments
**Endpoint:** `GET /admin/payments`

**Query Parameters:**
```
?page=1&limit=20&status=paid&method=upi&date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "booking_id": 101,
      "customer_name": "John Doe",
      "amount": 500,
      "payment_method": "upi",
      "status": "paid",
      "date": "2026-03-10 10:30:00"
    },
    {
      "booking_id": 102,
      "customer_name": "Jane Smith",
      "amount": 750,
      "payment_method": "card",
      "status": "paid",
      "date": "2026-03-12 11:00:00"
    }
  ],
  "pagination": {
    "total": 180,
    "current_page": 1
  }
}
```

---

### 6.2 Get Payment Details
**Endpoint:** `GET /admin/payments/{booking_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "customer_id": 1,
    "customer_name": "John Doe",
    "amount": 500,
    "payment_method": "upi",
    "status": "paid",
    "transaction_id": "TXN123456789",
    "date": "2026-03-10 10:30:00"
  }
}
```

---

### 6.3 Get Daily Summary
**Endpoint:** `GET /admin/payments/daily-summary`

**Query Parameters:**
```
?date=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "date": "2026-03-16",
    "total_transactions": 25,
    "total_amount": 12500.00,
    "by_method": [
      {
        "method": "upi",
        "count": 15,
        "amount": 7500.00
      },
      {
        "method": "card",
        "count": 8,
        "amount": 4500.00
      },
      {
        "method": "cash",
        "count": 2,
        "amount": 500.00
      }
    ]
  }
}
```

---

### 6.4 Reconcile Payment
**Endpoint:** `PUT /admin/payments/{booking_id}/reconcile`

**Request:**
```json
{
  "status": "verified",
  "notes": "Payment verified successfully"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "payment_status": "verified"
  }
}
```

---

### 6.5 Process Refund
**Endpoint:** `POST /admin/payments/process-refund`

**Request:**
```json
{
  "booking_id": 101,
  "refund_amount": 500,
  "reason": "Customer complaint - service not satisfactory"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "booking_id": 101,
    "refund_amount": 500,
    "reason": "Customer complaint - service not satisfactory"
  }
}
```

---

## 7. COUPON MANAGEMENT (5 Endpoints)

### 7.1 List All Coupons
**Endpoint:** `GET /admin/coupons`

**Query Parameters:**
```
?page=1&limit=20&status=active&search=SUMMER
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "code": "SUMMER20",
      "discount_type": "percentage",
      "discount_value": 20,
      "usage_count": 45,
      "max_usage": 100,
      "status": "active",
      "valid_till": "2026-12-31"
    },
    {
      "id": 2,
      "code": "FLAT500",
      "discount_type": "fixed",
      "discount_value": 500,
      "usage_count": 30,
      "max_usage": 50,
      "status": "active",
      "valid_till": "2026-06-30"
    }
  ],
  "pagination": {
    "total": 15,
    "current_page": 1
  }
}
```

---

### 7.2 Create Coupon
**Endpoint:** `POST /admin/coupons`

**Request:**
```json
{
  "code": "NEWYEAR30",
  "discount_type": "percentage",
  "discount_value": 30,
  "max_usage": 200,
  "valid_till": "2026-12-31",
  "description": "New Year Special Discount"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "code": "NEWYEAR30"
  }
}
```

---

### 7.3 Get Coupon Details
**Endpoint:** `GET /admin/coupons/{coupon_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "code": "SUMMER20",
    "discount_type": "percentage",
    "discount_value": 20,
    "description": "Summer discount offer",
    "usage_count": 45,
    "max_usage": 100,
    "valid_till": "2026-12-31",
    "status": "active",
    "created_at": "2026-01-01 10:00:00"
  }
}
```

---

### 7.4 Update Coupon
**Endpoint:** `PUT /admin/coupons/{coupon_id}`

**Request:**
```json
{
  "discount_value": 25,
  "max_usage": 150,
  "is_active": true
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "code": "SUMMER20"
  }
}
```

---

### 7.5 Delete Coupon
**Endpoint:** `DELETE /admin/coupons/{coupon_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Coupon deleted successfully"
}
```

---

## 8. COMPLAINT MANAGEMENT (6 Endpoints)

### 8.1 List All Complaints
**Endpoint:** `GET /admin/complaints`

**Query Parameters:**
```
?page=1&limit=20&status=open&priority=high&type=service_quality&search=complaint
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "Service Quality Issue",
      "type": "service_quality",
      "status": "open",
      "priority": "high",
      "user_name": "John Doe",
      "assigned_to": "Support Agent",
      "created_at": "2026-03-15 10:00:00"
    },
    {
      "id": 2,
      "title": "Payment Issue",
      "type": "payment",
      "status": "assigned",
      "priority": "medium",
      "user_name": "Jane Smith",
      "assigned_to": "Manager",
      "created_at": "2026-03-14 14:30:00"
    }
  ],
  "pagination": {
    "total": 25,
    "current_page": 1
  }
}
```

---

### 8.2 Get Complaint Details
**Endpoint:** `GET /admin/complaints/{complaint_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "Service Quality Issue",
    "description": "Maid did not complete the assigned cleaning tasks",
    "type": "service_quality",
    "status": "open",
    "priority": "high",
    "user": {
      "id": 1,
      "name": "John Doe",
      "phone": "9876543210"
    },
    "assigned_to": "Support Agent",
    "refund_amount": 0,
    "messages_count": 3,
    "created_at": "2026-03-15 10:00:00"
  }
}
```

---

### 8.3 Assign Complaint
**Endpoint:** `PUT /admin/complaints/{complaint_id}/assign`

**Request:**
```json
{
  "admin_id": 2
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "complaint_id": 1,
    "status": "assigned"
  }
}
```

---

### 8.4 Resolve Complaint
**Endpoint:** `PUT /admin/complaints/{complaint_id}/resolve`

**Request:**
```json
{
  "resolution_notes": "Issue resolved - refund of 500 processed",
  "refund_amount": 500
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "complaint_id": 1,
    "status": "resolved"
  }
}
```

---

### 8.5 Add Message to Complaint
**Endpoint:** `POST /admin/complaints/{complaint_id}/messages`

**Request:**
```json
{
  "message": "We have reviewed your complaint and will process the refund within 24 hours"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "message": "We have reviewed your complaint and will process the refund within 24 hours",
    "created_at": "2026-03-16 10:00:00"
  }
}
```

---

### 8.6 Get Complaint Messages
**Endpoint:** `GET /admin/complaints/{complaint_id}/messages`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "admin_name": "Support Agent",
      "message": "We received your complaint",
      "created_at": "2026-03-15 10:10:00"
    },
    {
      "id": 2,
      "admin_name": "Manager",
      "message": "Escalating this to our management team",
      "created_at": "2026-03-15 15:30:00"
    },
    {
      "id": 3,
      "admin_name": "Support Agent",
      "message": "Issue resolved - refund processed",
      "created_at": "2026-03-16 10:00:00"
    }
  ]
}
```

---

## 9. REVIEW MANAGEMENT (4 Endpoints)

### 9.1 List All Reviews
**Endpoint:** `GET /admin/reviews`

**Query Parameters:**
```
?page=1&limit=20&rating=5&status=published
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_name": "John Doe",
      "maid_name": "Priya Sharma",
      "rating": 5,
      "comment": "Excellent service, very professional",
      "status": "published",
      "created_at": "2026-03-15 10:00:00"
    },
    {
      "id": 2,
      "user_name": "Jane Smith",
      "maid_name": "Anjali Patel",
      "rating": 4,
      "comment": "Good service, arrived on time",
      "status": "published",
      "created_at": "2026-03-14 14:00:00"
    }
  ],
  "pagination": {
    "total": 100,
    "current_page": 1
  }
}
```

---

### 9.2 Get Review Details
**Endpoint:** `GET /admin/reviews/{review_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user": {
      "id": 1,
      "name": "John Doe"
    },
    "maid": {
      "id": 1,
      "name": "Priya Sharma"
    },
    "booking_id": 101,
    "rating": 5,
    "comment": "Excellent service, very professional and thorough",
    "status": "published",
    "created_at": "2026-03-15 10:00:00"
  }
}
```

---

### 9.3 Approve Review
**Endpoint:** `PUT /admin/reviews/{review_id}/approve`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "published"
  }
}
```

---

### 9.4 Reject Review
**Endpoint:** `PUT /admin/reviews/{review_id}/reject`

**Request:**
```json
{
  "reason": "Contains inappropriate language"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "rejected"
  }
}
```

---

## 10. NOTIFICATION MANAGEMENT (2 Endpoints)

### 10.1 Get Notifications
**Endpoint:** `GET /admin/notifications`

**Query Parameters:**
```
?page=1&unread_only=true
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "New Complaint",
      "message": "A new complaint has been filed",
      "type": "complaint",
      "is_read": false,
      "created_at": "2026-03-16 10:00:00"
    },
    {
      "id": 2,
      "title": "Low Maid Availability",
      "message": "Only 2 maids available in central Mumbai",
      "type": "alert",
      "is_read": false,
      "created_at": "2026-03-16 09:30:00"
    }
  ],
  "pagination": {
    "total": 5,
    "current_page": 1
  }
}
```

---

### 10.2 Mark Notification as Read
**Endpoint:** `PUT /admin/notifications/{notification_id}/mark-read`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "is_read": true
  }
}
```

---

## 11. ANALYTICS (5 Endpoints)

### 11.1 Dashboard
**Endpoint:** `GET /admin/analytics/dashboard`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "total_users": 500,
    "total_maids": 50,
    "active_bookings": 25,
    "total_revenue": 125000.00,
    "period_from": "2026-03-01",
    "period_to": "2026-03-16"
  }
}
```

---

### 11.2 Growth Analytics
**Endpoint:** `GET /admin/analytics/growth`

**Query Parameters:**
```
?days=30
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "user_growth": [
      {
        "date": "2026-02-15",
        "count": 10
      },
      {
        "date": "2026-02-16",
        "count": 8
      },
      {
        "date": "2026-03-16",
        "count": 15
      }
    ],
    "maid_growth": [
      {
        "date": "2026-02-15",
        "count": 2
      },
      {
        "date": "2026-03-16",
        "count": 3
      }
    ]
  }
}
```

---

### 11.3 Revenue Analytics
**Endpoint:** `GET /admin/analytics/revenue`

**Query Parameters:**
```
?days=30
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "revenue_trend": [
      {
        "date": "2026-02-15",
        "amount": 5000.00
      },
      {
        "date": "2026-02-16",
        "amount": 4500.00
      },
      {
        "date": "2026-03-16",
        "amount": 8500.00
      }
    ],
    "total_revenue": 125000.00
  }
}
```

---

### 11.4 Booking Analytics
**Endpoint:** `GET /admin/analytics/bookings`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "period_from": "2026-03-01",
    "period_to": "2026-03-16",
    "total_bookings": 250,
    "completed_bookings": 230,
    "cancelled_bookings": 20,
    "incomplete_bookings": 0,
    "completion_rate": 92.00
  }
}
```

---

### 11.5 Complaint Analytics
**Endpoint:** `GET /admin/analytics/complaints`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-16
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "period_from": "2026-03-01",
    "period_to": "2026-03-16",
    "total_complaints": 15,
    "resolved_complaints": 12,
    "pending_complaints": 3,
    "by_type": [
      {
        "type": "service_quality",
        "count": 8
      },
      {
        "type": "payment",
        "count": 4
      },
      {
        "type": "maid_behavior",
        "count": 3
      }
    ]
  }
}
```

---

## 12. SETTINGS (6 Endpoints)

### 12.1 Get All Settings
**Endpoint:** `GET /admin/settings`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "app_name": "Pronto",
    "support_email": "support@pronto.local",
    "commission_percentage": "20",
    "min_booking_amount": "300",
    "max_booking_hours": "8",
    "auto_accept_time": "60"
  }
}
```

---

### 12.2 Bulk Update Settings
**Endpoint:** `POST /admin/settings/bulk-update`

**Request:**
```json
{
  "settings": [
    {
      "key": "app_name",
      "value": "Pronto Pro"
    },
    {
      "key": "commission_percentage",
      "value": "25"
    },
    {
      "key": "support_email",
      "value": "help@pronto.local"
    }
  ]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Settings updated successfully"
}
```

---

### 12.3 Get Specific Setting
**Endpoint:** `GET /admin/settings/{key}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "key": "app_name",
    "value": "Pronto",
    "description": "Application Name"
  }
}
```

---

### 12.4 Update Setting
**Endpoint:** `PUT /admin/settings/{key}`

**Request:**
```json
{
  "value": "Pronto Premium"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "key": "app_name",
    "value": "Pronto Premium"
  }
}
```

---

### 12.5 Delete Setting
**Endpoint:** `DELETE /admin/settings/{key}`

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Setting deleted successfully"
}
```

---

### 12.6 Cache Status
**Endpoint:** `GET /admin/settings/cache-control`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "cache_status": "active",
    "cache_size_mb": 512,
    "last_cleared_at": null
  }
}
```

---

---

# PARTNER API

**Base URL:** `http://localhost:8000/api/partner`  
**Authentication:** Bearer Token (for protected routes)  
**Default Test OTP:** `123456`  
**Test PIN:** `1234`

---

## 1. AUTHENTICATION (3 Endpoints)

### 1.1 Partner Login (Send OTP)
**Endpoint:** `POST /partner/auth/login`

**Request:**
```json
{
  "phone": "9876543220"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP sent to your phone",
  "data": {
    "phone": "9876543220",
    "otp_expires_in": 600
  }
}
```

**Note:** For testing, OTP is `123456`

---

### 1.2 Verify OTP
**Endpoint:** `POST /partner/auth/verify-otp`

**Request:**
```json
{
  "phone": "9876543220",
  "otp": "123456"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "api_token": "partner_abcd1234efgh5678ijkl9012mnop3456qrst",
    "partner": {
      "id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220",
      "is_verified": true
    }
  }
}
```

---

### 1.3 Resend OTP
**Endpoint:** `POST /partner/auth/resend-otp`

**Request:**
```json
{
  "phone": "9876543220"
}
```

**Response (200 OK):**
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

## 2. PARTNER PROFILE (4 Endpoints)

### 2.1 Get Profile
**Endpoint:** `GET /partner/profile`

**Headers:**
```
Authorization: Bearer partner_abcd1234efgh5678ijkl9012mnop3456qrst
Content-Type: application/json
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "phone": "9876543220",
    "email": "priya@example.com",
    "gender": "female",
    "age": 28,
    "experience": 5,
    "photo_url": "https://example.com/photo.jpg",
    "rating": 4.8,
    "reviews_count": 25,
    "total_jobs": 45,
    "is_verified": true,
    "is_active": true,
    "created_at": "2026-02-01 10:00:00"
  }
}
```

---

### 2.2 Get Profile Overview (My Profile Tab)
**Endpoint:** `GET /partner/profile/overview`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "name": "Priya Sharma",
    "photo_url": "https://example.com/photo.jpg",
    "rating": 4.8,
    "total_jobs": 45,
    "reviews_count": 25,
    "age": 28,
    "experience": 5,
    "gender": "female",
    "phone": "9876543220"
  }
}
```

---

### 2.3 Update Profile
**Endpoint:** `PUT /partner/profile`

**Request:**
```json
{
  "name": "Priya Sharma",
  "email": "priya.new@example.com",
  "age": 29,
  "gender": "female"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "email": "priya.new@example.com"
  }
}
```

---

### 2.4 Upload Profile Photo
**Endpoint:** `POST /partner/profile/photo`

**Request:**
```
Form-Data:
  photo: [image file]
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "photo_url": "https://example.com/uploads/partner_photo_123.jpg"
  }
}
```

---

## 3. PROFESSIONAL DETAILS (6 Endpoints)

### 3.1 Get Professional Details
**Endpoint:** `GET /partner/professional-details`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "languages": ["Hindi", "English", "Marathi"],
    "experience_years": 5,
    "specializations": ["cooking", "childcare", "cleaning"],
    "emergency_contact": "+919876543230",
    "emergency_contact_name": "Rahul Sharma",
    "id_proof_type": "aadhar",
    "id_proof_url": "https://example.com/id_proof.pdf",
    "is_id_verified": true,
    "other_proof_url": "https://example.com/other_proof.pdf",
    "is_professional_complete": true
  }
}
```

---

### 3.2 Update Professional Details
**Endpoint:** `PUT /partner/professional-details`

**Request:**
```json
{
  "languages": ["Hindi", "English", "Marathi", "Gujarati"],
  "experience_years": 6,
  "specializations": ["cooking", "childcare", "cleaning", "gardening"]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Professional details updated",
  "data": {
    "id": 1
  }
}
```

---

### 3.3 Upload ID Proof
**Endpoint:** `POST /partner/professional-details/id-proof`

**Request:**
```
Form-Data:
  id_proof_type: "aadhar"
  id_proof: [document file]
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id_proof_url": "https://example.com/id_proof_123.pdf"
  }
}
```

---

### 3.4 Upload Other Proof
**Endpoint:** `POST /partner/professional-details/other-proof`

**Request:**
```
Form-Data:
  other_proof: [document file]
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "other_proof_url": "https://example.com/other_proof_456.pdf"
  }
}
```

---

### 3.5 Update Emergency Contact
**Endpoint:** `PUT /partner/professional-details/emergency-contact`

**Request:**
```json
{
  "emergency_contact": "+919876543230",
  "emergency_contact_name": "Rahul Sharma"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Emergency contact updated"
}
```

---

### 3.6 Get Verification Status (Onboarding Checklist)
**Endpoint:** `GET /partner/verification-status`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "profile_photo": {
      "completed": true,
      "percentage": 100
    },
    "personal_info": {
      "completed": true,
      "percentage": 100
    },
    "contact_details": {
      "completed": true,
      "percentage": 100
    },
    "professional_info": {
      "completed": true,
      "percentage": 100
    },
    "id_verification": {
      "completed": true,
      "status": "verified",
      "percentage": 100
    },
    "services_selection": {
      "completed": true,
      "percentage": 100
    },
    "bank_details": {
      "completed": false,
      "percentage": 0
    },
    "emergency_contact": {
      "completed": true,
      "percentage": 100
    },
    "overall_completion": 87.5,
    "is_profile_submitted": false,
    "can_accept_bookings": false
  }
}
```

---

### 3.7 Submit Profile (Complete Onboarding)
**Endpoint:** `POST /partner/submit-profile`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Profile submitted for verification",
  "data": {
    "id": 1,
    "is_profile_submitted": true
  }
}
```

---

## 4. SERVICES (1 Endpoint)

### 4.1 Get Available Services
**Endpoint:** `GET /partner/services`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Cleaning",
      "description": "General house cleaning",
      "icon": "broom",
      "durations": [
        {
          "id": 1,
          "duration": 1,
          "unit": "hour",
          "price": 200
        },
        {
          "id": 2,
          "duration": 2,
          "unit": "hours",
          "price": 350
        }
      ]
    },
    {
      "id": 2,
      "name": "Cooking",
      "description": "Prepare home-cooked meals",
      "icon": "chef",
      "durations": [
        {
          "id": 3,
          "duration": 1,
          "unit": "hour",
          "price": 300
        }
      ]
    },
    {
      "id": 3,
      "name": "Childcare",
      "description": "Look after children",
      "icon": "child",
      "durations": [
        {
          "id": 5,
          "duration": 4,
          "unit": "hours",
          "price": 800
        }
      ]
    }
  ]
}
```

---

## 5. HELP & SUPPORT (3 Endpoints)

### 5.1 Get Help & Support
**Endpoint:** `GET /partner/help-support`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "faqs": [
      {
        "id": 1,
        "question": "How do I accept a job?",
        "answer": "Open the app, go to Job Requests, and tap Accept when you're ready to take the job."
      },
      {
        "id": 2,
        "question": "How do I view my earnings?",
        "answer": "Go to My Earnings tab to see daily and monthly earnings breakdown."
      }
    ],
    "contact": {
      "email": "support@pronto.local",
      "phone": "9876543210",
      "whatsapp": "919876543210"
    }
  }
}
```

---

### 5.2 Get Support Chat Messages
**Endpoint:** `GET /partner/support/chat`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "message": "How can I increase my bookings?",
      "sender": "partner",
      "created_at": "2026-03-15 10:00:00"
    },
    {
      "id": 2,
      "message": "Our AI matching system considers your ratings, availability, and booking history. You can also:",
      "sender": "support",
      "created_at": "2026-03-15 10:05:00"
    }
  ]
}
```

---

### 5.3 Send Support Message
**Endpoint:** `POST /partner/support/chat`

**Request:**
```json
{
  "message": "How do I withdraw my earnings?"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "message": "How do I withdraw my earnings?",
    "created_at": "2026-03-16 10:00:00"
  }
}
```

---

## 6. DASHBOARD (8 Endpoints)

### 6.1 Get Main Dashboard
**Endpoint:** `GET /partner/dashboard`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "welcome_message": "Good Morning, Priya!",
    "total_jobs_completed": 45,
    "rating": 4.8,
    "earnings_today": 1500.00,
    "pending_approvals": 0,
    "available_jobs_nearby": 5,
    "profile_completion": 87.5,
    "quick_stats": {
      "this_month_jobs": 12,
      "this_month_earnings": 18000.00,
      "response_rate": 95,
      "cancellation_rate": 5
    }
  }
}
```

---

### 6.2 Get Earnings Overview (My Earnings Tab)
**Endpoint:** `GET /partner/earnings`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "today_earnings": 1500.00,
    "this_week_earnings": 8500.00,
    "this_month_earnings": 18000.00,
    "total_earnings": 45000.00,
    "pending_earnings": 2000.00,
    "last_7_days": [
      {
        "date": "2026-03-10",
        "earnings": 1200.00,
        "jobs": 3
      },
      {
        "date": "2026-03-11",
        "earnings": 1500.00,
        "jobs": 4
      },
      {
        "date": "2026-03-16",
        "earnings": 1500.00,
        "jobs": 3
      }
    ]
  }
}
```

---

### 6.3 Get Recent Payments
**Endpoint:** `GET /partner/earnings/recent-payments`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "amount": 5000.00,
      "date": "2026-03-15 18:00:00",
      "status": "paid",
      "payment_method": "bank_transfer"
    },
    {
      "id": 2,
      "amount": 8000.00,
      "date": "2026-03-08 18:00:00",
      "status": "paid",
      "payment_method": "bank_transfer"
    }
  ]
}
```

---

### 6.4 Get Job Requests
**Endpoint:** `GET /partner/job-requests`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "service": "Cleaning",
      "location": "Central Mumbai",
      "scheduled_date": "2026-03-17 14:00",
      "duration": "2 hours",
      "amount": 500,
      "customer_rating": 4.5,
      "distance_km": 2.5
    },
    {
      "id": 102,
      "customer_name": "Jane Smith",
      "service": "Cooking",
      "location": "South Mumbai",
      "scheduled_date": "2026-03-18 10:00",
      "duration": "1 hour",
      "amount": 300,
      "customer_rating": 4.8,
      "distance_km": 5.0
    }
  ]
}
```

---

### 6.5 Get Upcoming Jobs
**Endpoint:** `GET /partner/upcoming-jobs`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "service": "Cleaning",
      "location": "Central Mumbai",
      "scheduled_date": "2026-03-17 14:00",
      "duration": "2 hours",
      "amount": 500,
      "customer_contact": "9876543210"
    },
    {
      "id": 103,
      "customer_name": "Robert Johnson",
      "service": "Childcare",
      "location": "Bandra",
      "scheduled_date": "2026-03-20 09:00",
      "duration": "4 hours",
      "amount": 800,
      "customer_contact": "9876543211"
    }
  ]
}
```

---

### 6.6 Accept Job Request
**Endpoint:** `POST /partner/job-requests/{booking_id}/accept`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Job accepted successfully",
  "data": {
    "booking_id": 101,
    "status": "accepted"
  }
}
```

---

### 6.7 Reject Job Request
**Endpoint:** `POST /partner/job-requests/{booking_id}/reject`

**Request:**
```json
{
  "reason": "Not available at that time"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Job rejected",
  "data": {
    "booking_id": 101,
    "status": "rejected"
  }
}
```

---

### 6.8 Get Today's Earnings
**Endpoint:** `GET /partner/earnings-today`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "total_today": 1500.00,
    "jobs_completed": 3,
    "breakdown": [
      {
        "booking_id": 201,
        "amount": 500,
        "time": "10:00 - 12:00"
      },
      {
        "booking_id": 202,
        "amount": 600,
        "time": "14:00 - 15:30"
      },
      {
        "booking_id": 203,
        "amount": 400,
        "time": "16:00 - 17:30"
      }
    ]
  }
}
```

---

## 7. BOOKING FLOW (7 Endpoints)

### 7.1 Update Location
**Endpoint:** `PUT /partner/location`

**Request:**
```json
{
  "latitude": 19.0760,
  "longitude": 72.8777,
  "is_online": true
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Location updated",
  "data": {
    "latitude": 19.0760,
    "longitude": 72.8777,
    "is_online": true,
    "updated_at": "2026-03-16 10:00:00"
  }
}
```

---

### 7.2 Get Nearby Jobs
**Endpoint:** `GET /partner/bookings/nearby`

**Query Parameters:**
```
?latitude=19.0760&longitude=72.8777&radius=10
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "service": "Cleaning",
      "location": "Central Mumbai",
      "scheduled_date": "2026-03-17 14:00",
      "amount": 500,
      "distance_km": 2.5,
      "customer_rating": 4.5
    },
    {
      "id": 102,
      "customer_name": "Jane Smith",
      "service": "Cooking",
      "location": "South Mumbai",
      "scheduled_date": "2026-03-18 10:00",
      "amount": 300,
      "distance_km": 5.0,
      "customer_rating": 4.8
    }
  ]
}
```

---

### 7.3 Get My Jobs (My Jobs Tab)
**Endpoint:** `GET /partner/bookings/my-jobs`

**Query Parameters:**
```
?status=upcoming
```

**Status Options:** `upcoming`, `ongoing`, `completed`

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 101,
      "customer_name": "John Doe",
      "service": "Cleaning",
      "scheduled_date": "2026-03-17 14:00",
      "duration": "2 hours",
      "amount": 500,
      "status": "upcoming"
    },
    {
      "id": 103,
      "customer_name": "Robert Johnson",
      "service": "Childcare",
      "scheduled_date": "2026-03-20 09:00",
      "duration": "4 hours",
      "amount": 800,
      "status": "upcoming"
    }
  ]
}
```

---

### 7.4 Get Booking Details
**Endpoint:** `GET /partner/bookings/{booking_id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 101,
    "booking_type": "scheduled",
    "status": "accepted",
    "customer": {
      "id": 1,
      "name": "John Doe",
      "phone": "9876543210",
      "rating": 4.5,
      "address": "123 Main Street, Central Mumbai"
    },
    "service": "Cleaning",
    "scheduled_date": "2026-03-17 14:00",
    "duration": "2 hours",
    "amount": 500,
    "notes": "Please clean bedroom and kitchen thoroughly"
  }
}
```

---

### 7.5 Accept Booking
**Endpoint:** `POST /partner/bookings/{booking_id}/accept`

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Booking accepted",
  "data": {
    "booking_id": 101,
    "status": "accepted"
  }
}
```

---

### 7.6 Reject Booking
**Endpoint:** `POST /partner/bookings/{booking_id}/reject`

**Request:**
```json
{
  "reason": "Not available"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Booking rejected",
  "data": {
    "booking_id": 101,
    "status": "rejected"
  }
}
```

---

### 7.7 Verify PIN (Start Job)
**Endpoint:** `POST /partner/bookings/{booking_id}/verify-pin`

**Request:**
```json
{
  "pin": "1234"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "PIN verified - Job started",
  "data": {
    "booking_id": 101,
    "status": "in_progress",
    "started_at": "2026-03-17 14:00:00"
  }
}
```

---

### 7.8 Complete Booking
**Endpoint:** `POST /partner/bookings/{booking_id}/complete`

**Request:**
```json
{
  "notes": "Service completed successfully"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Job completed",
  "data": {
    "booking_id": 101,
    "status": "completed",
    "amount_earned": 500,
    "completed_at": "2026-03-17 16:00:00"
  }
}
```

---

### 7.9 Download Invoice
**Endpoint:** `GET /partner/bookings/{booking_id}/invoice`

**Response (200 OK):**
```
Binary PDF file or:
{
  "success": true,
  "data": {
    "invoice_url": "https://example.com/invoices/booking_101.pdf",
    "booking_id": 101,
    "amount": 500,
    "date": "2026-03-17"
  }
}
```

---

## 8. LOGOUT (1 Endpoint)

### 8.1 Logout
**Endpoint:** `POST /partner/auth/logout`

**Headers:**
```
Authorization: Bearer partner_{token}
Content-Type: application/json
```

**Request:**
```json
{}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

## Common Response Codes

### Success Responses
- **200 OK** - Request successful
- **201 Created** - Resource created successfully

### Error Responses
- **400 Bad Request** - Invalid request parameters
- **401 Unauthorized** - Invalid or missing authentication
- **404 Not Found** - Resource not found
- **422 Unprocessable Entity** - Validation error
- **500 Internal Server Error** - Server error

---

## Error Response Format

```json
{
  "success": false,
  "message": "Error description",
  "errors": {
    "field_name": ["Error message for this field"]
  }
}
```

---

## Authentication Headers

All protected endpoints require:
```
Authorization: Bearer {api_token}
Content-Type: application/json
```

---

## Pagination

List endpoints support pagination:

**Query Parameters:**
```
?page=1          // Page number (default: 1)
&limit=20        // Records per page (default: 20)
```

**Response:**
```json
{
  "pagination": {
    "total": 100,
    "per_page": 20,
    "current_page": 1
  }
}
```

---

## Date Format

All dates use ISO 8601 format:
```
2026-03-16
2026-03-16T10:00:00
2026-03-16 10:00:00
```

---

**End of Documentation**

Generated: March 16, 2026
