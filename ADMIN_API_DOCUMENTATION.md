# Pronto Admin API Documentation
**Version:** 1.2 | **Last Updated:** April 6, 2026 | **Total Endpoints:** 65

---

## Table of Contents
1. [Authentication (2)](#1-authentication)
2. [Admin Accounts (4)](#2-admin-accounts)
3. [User Management (6)](#3-user-management)
4. [Maid Management (9)](#4-maid-management)
5. [Booking Management (7)](#5-booking-management)
6. [Payment Management (5)](#6-payment-management)
7. [Coupon Management (5)](#7-coupon-management)
8. [Complaint Management (6)](#8-complaint-management)
9. [Review Management (4)](#9-review-management)
10. [Notification Management (2)](#10-notification-management)
11. [Analytics (5)](#11-analytics)
12. [Settings (6)](#12-settings)
13. [Service Management (6)](#13-service-management)

---

## Overview

**Base URL:** `http://localhost:8000/api/admin`  
**Authentication:** Bearer Token  
**Response Format:** JSON  
**Total Endpoints:** 65

### Common Headers
```
Authorization: Bearer admin_{token}
Content-Type: application/json
```

---

# 1. AUTHENTICATION

**2 Endpoints** | Manage admin login and logout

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

# 2. ADMIN ACCOUNTS

**4 Endpoints** | Manage admin accounts, roles, and permissions

### 2.1 List All Admin Accounts
**Endpoint:** `GET /admin/accounts`

**Query Parameters:**
```
?page=1&limit=20&role=Manager&status=active&sort_by=created_at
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

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Admin account deleted successfully"
}
```

---

# 3. USER MANAGEMENT

**6 Endpoints** | Manage user accounts, bookings, and payments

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

# 4. MAID MANAGEMENT

**9 Endpoints** | Manage partner/maid profiles, document verification, and earnings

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

### 4.5 Verification Queue (All Submitted Profiles)
**Endpoint:** `GET /admin/maids/verifications`

**Query Parameters:**
```
?search=priya&status=pending&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "partner_id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220",
      "profile_submitted": true,
      "profile_submitted_at": "2026-04-05 18:20:00",
      "verification_status": "pending",
      "documents": {
        "id_proof": {
          "type": "aadhar",
          "url": "http://localhost:8000/storage/profile_documents/partners/id_proof/id_proof_1_123.jpg",
          "uploaded": true
        },
        "other_proof": {
          "type": "utility_bill",
          "url": "http://localhost:8000/storage/profile_documents/partners/other_proof/other_proof_1_123.pdf",
          "uploaded": true
        }
      }
    }
  ],
  "pagination": {
    "total": 15,
    "current_page": 1,
    "per_page": 20,
    "last_page": 1
  }
}
```

---

### 4.6 Get Verification Details (Single Partner)
**Endpoint:** `GET /admin/maids/{maid_id}/verification`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "partner_id": 1,
    "name": "Priya Sharma",
    "phone": "9876543220",
    "is_verified": false,
    "is_id_verified": false,
    "is_professional_complete": true,
    "profile_submitted": true,
    "profile_submitted_at": "2026-04-05 18:20:00",
    "verification_status": "pending",
    "documents": {
      "id_proof": {
        "type": "aadhar",
        "url": "http://localhost:8000/storage/profile_documents/partners/id_proof/id_proof_1_123.jpg",
        "uploaded": true
      },
      "other_proof": {
        "type": "utility_bill",
        "url": "http://localhost:8000/storage/profile_documents/partners/other_proof/other_proof_1_123.pdf",
        "uploaded": true
      }
    }
  }
}
```

---

### 4.7 Verify Maid Documents
**Endpoint:** `PUT /admin/maids/{maid_id}/verify-documents`

**Request:**
```json
{
  "document_type": "all",
  "verified": true,
  "notes": "All documents reviewed and approved"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "document_type": "all",
    "is_verified": true,
    "is_id_verified": true
  }
}
```

---

### 4.8 Get All Partner Earnings
**Endpoint:** `GET /admin/maids/earnings`

**Query Parameters:**
```
?date_from=2026-03-01&date_to=2026-03-31&search=priya&status=active&sort_by=total_earnings&sort_dir=desc&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "summary": {
    "period_from": "2026-03-01",
    "period_to": "2026-03-31",
    "partners_with_earnings": 24,
    "total_completed_jobs": 430,
    "total_earnings": 245000.00,
    "currency": "₹"
  },
  "data": [
    {
      "partner_id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220",
      "status": "active",
      "is_verified": true,
      "total_completed_jobs": 45,
      "total_earnings": 32500.00,
      "last_completed_at": "2026-03-30 17:25:00"
    }
  ],
  "pagination": {
    "total": 50,
    "current_page": 1,
    "per_page": 20,
    "last_page": 3
  }
}
```

---

### 4.9 Get Maid Earnings (Single Partner)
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

# 5. BOOKING MANAGEMENT

**7 Endpoints** | Manage all bookings, assignments, and status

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

# 6. PAYMENT MANAGEMENT

**5 Endpoints** | Process and reconcile payments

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

# 7. COUPON MANAGEMENT

**5 Endpoints** | Create and manage promotional coupons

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

# 8. COMPLAINT MANAGEMENT

**6 Endpoints** | Handle customer support tickets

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

# 9. REVIEW MANAGEMENT

**4 Endpoints** | Approve and manage user reviews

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

# 10. NOTIFICATION MANAGEMENT

**2 Endpoints** | Manage admin notifications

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

# 11. ANALYTICS

**5 Endpoints** | View platform analytics and performance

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

# 12. SETTINGS

**6 Endpoints** | Manage platform settings and configuration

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

## Response Codes

### Success
- **200 OK** - Request successful
- **201 Created** - Resource created successfully

### Client Errors
- **400 Bad Request** - Invalid request parameters
- **401 Unauthorized** - Invalid or missing authentication
- **404 Not Found** - Resource not found
- **422 Unprocessable Entity** - Validation error

### Server Errors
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

## Pagination

All list endpoints support pagination:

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

# 13. SERVICE MANAGEMENT

**6 Endpoints** | Create and manage cleaning services shown to users and partners

### 13.1 List All Services
**Endpoint:** `GET /admin/services`

**Query Parameters:**
```
?search=cleaning&category=Cleaning&status=active&page=1
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Home Deep Cleaning",
      "category": "Cleaning",
      "price": 499,
      "duration": 120,
      "image_url": "http://localhost:8000/storage/services/abc.jpg",
      "is_active": true,
      "status": "active",
      "rating": 4.5,
      "reviews_count": 20,
      "created_at": "2026-04-02 10:00:00"
    }
  ],
  "pagination": {
    "total": 10,
    "current_page": 1,
    "per_page": 20,
    "last_page": 1
  }
}
```

---

### 13.2 Create Service
**Endpoint:** `POST /admin/services`

**Request (required fields only):**
```json
{
  "name": "Home Deep Cleaning",
  "category": "Cleaning",
  "price": 499,
  "duration": 120
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Service created successfully.",
  "data": {
    "id": 1,
    "name": "Home Deep Cleaning",
    "category": "Cleaning",
    "description": null,
    "price": 499,
    "duration": 120,
    "image_url": null,
    "is_active": true,
    "status": "active",
    "rating": 0,
    "reviews_count": 0,
    "includes": [],
    "does_not_include": [],
    "how_its_done": [],
    "created_at": "2026-04-02 10:00:00",
    "updated_at": "2026-04-02 10:00:00"
  }
}
```

---

### 13.3 Get Service Details
**Endpoint:** `GET /admin/services/{id}`

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Home Deep Cleaning",
    "category": "Cleaning",
    "description": "Full home deep cleaning service",
    "price": 499,
    "duration": 120,
    "image_url": "http://localhost:8000/storage/services/abc.jpg",
    "is_active": true,
    "status": "active",
    "rating": 4.5,
    "reviews_count": 20,
    "includes": ["Mopping", "Dusting", "Bathroom cleaning"],
    "does_not_include": ["Laundry", "Cooking"],
    "how_its_done": ["Partner arrives", "Cleaning begins", "Walkthrough done"],
    "created_at": "2026-04-02 10:00:00",
    "updated_at": "2026-04-02 10:00:00"
  }
}
```

**Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Service not found."
}
```

---

### 13.4 Update Service
**Endpoint:** `PUT /admin/services/{id}`

**Request (required fields only — send only what you want to change):**
```json
{
  "name": "Home Deep Cleaning",
  "category": "Cleaning",
  "price": 599,
  "duration": 150
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Service updated successfully.",
  "data": {
    "id": 1,
    "name": "Home Deep Cleaning",
    "category": "Cleaning",
    "price": 599,
    "duration": 150,
    "is_active": true,
    "status": "active",
    "updated_at": "2026-04-02 11:00:00"
  }
}
```

---

### 13.5 Toggle Service Status (Active / Inactive)
**Endpoint:** `PUT /admin/services/{id}/toggle-status`

No request body needed.

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Service status updated.",
  "data": {
    "id": 1,
    "is_active": false,
    "status": "inactive"
  }
}
```

---

### 13.6 Delete Service
**Endpoint:** `DELETE /admin/services/{id}`

No request body needed.

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Service deleted successfully."
}
```

**Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Service not found."
}
```

---

**End of Admin API Documentation**

Generated: April 2, 2026 | Total Endpoints: 62
