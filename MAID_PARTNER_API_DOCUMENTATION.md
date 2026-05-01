# Pronto Maid/Partner API Documentation
**Version:** 1.3 | **Last Updated:** April 16, 2026 | **Total Endpoints:** ~40

---

## Table of Contents
1. [Authentication (8)](#1-authentication)
2. [Partner Profile (4)](#2-partner-profile)
3. [Professional Details (7)](#3-professional-details)
4. [Services (1)](#4-services)
5. [Help & Support (3)](#5-help--support)
6. [Dashboard (8)](#6-dashboard)
7. [Booking Flow (9)](#7-booking-flow)
8. [Logout (1)](#8-logout)
9. [Service Preferences (2)](#9-service-preferences)
10. [Bank Account Details (2)](#10-bank-account-details)

---

## Overview

**Base URL:** `http://localhost:8000/api/partner`  
**Authentication:** Bearer Token (protected routes)  
**Response Format:** JSON  
**Total Endpoints:** ~35

### Testing Credentials
- **Forgot Password OTP (static):** `12345`
- **Legacy Login OTP (deprecated):** `123456`
- **Default PIN:** `1234`
- **Test Phone:** `9876543220`

### Common Headers (Protected Routes)
```
Authorization: Bearer partner_{token}
Content-Type: application/json
```

---

# 1. AUTHENTICATION

**8 Endpoints** | Signup + password login + forgot password OTP flow (+ legacy OTP endpoints)

### 1.1 Partner Signup (New User)
**Endpoint:** `POST /partner/auth/signup`

**Notes:** No authentication required

**Request:**
```json
{
  "name": "Sita Devi",
  "phone": "9876543220",
  "email": "sita@example.com",
  "password": "Password@123",
  "password_confirmation": "Password@123"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Account created successfully. Please login with phone and password.",
  "data": {
    "id": 1,
    "name": "Sita Devi",
    "phone": "9876543220",
    "email": "sita@example.com",
    "status": "partner"
  }
}
```

---

### 1.2 Partner Login (Phone + Password)
**Endpoint:** `POST /partner/auth/login`

**Notes:** No authentication required

**Request:**
```json
{
  "phone": "9876543220",
  "password": "Password@123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "id": 1,
    "name": "Sita Devi",
    "phone": "9876543220",
    "email": "sita@example.com",
    "status": "partner",
    "api_token": "partner_abcd1234efgh5678ijkl9012mnop3456qrst"
  }
}
```

---

### 1.3 Forgot Password - Send OTP (Email)
**Endpoint:** `POST /partner/auth/forgot-password/send-otp`

**Notes:** No authentication required

**Request:**
```json
{
  "email": "sita@example.com"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP sent to email successfully.",
  "data": {
    "email": "sita@example.com",
    "otp_expires_at": "2026-04-16 15:30:00"
  }
}
```

**Test Note:** Static OTP is `12345` and valid for 30 minutes (SMTP integration can replace this later)

---

### 1.4 Forgot Password - Verify OTP
**Endpoint:** `POST /partner/auth/forgot-password/verify-otp`

**Notes:** No authentication required

**Request:**
```json
{
  "email": "sita@example.com",
  "otp": "12345"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP verified successfully. You can now set a new password.",
  "data": {
    "email": "sita@example.com",
    "otp_verified": true
  }
}
```

---

### 1.5 Forgot Password - Reset Password
**Endpoint:** `POST /partner/auth/forgot-password/reset-password`

**Notes:** No authentication required

**Request:**
```json
{
  "email": "sita@example.com",
  "otp": "12345",
  "new_password": "NewPassword@123",
  "new_password_confirmation": "NewPassword@123"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Password changed successfully.",
  "data": {
    "email": "sita@example.com"
  }
}
```

---

### 1.6 Verify OTP (Legacy - Deprecated)
**Endpoint:** `POST /partner/auth/verify-otp`

**Notes:** Kept only for backward compatibility with old mobile OTP flow

---

### 1.7 Resend OTP (Legacy - Deprecated)
**Endpoint:** `POST /partner/auth/resend-otp`

**Notes:** Kept only for backward compatibility with old mobile OTP flow

---

### 1.8 Logout
**Endpoint:** `POST /partner/auth/logout`

**Notes:** Authentication required

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

# 2. PARTNER PROFILE

**4 Endpoints** | Manage personal profile information

### 2.1 Get Profile
**Endpoint:** `GET /partner/profile`

**Authentication:** Required

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Priya Sharma",
    "phone": "9876543220",
    "status": "partner",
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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

**Request:**
```
Form-Data:
  photo: [image file - JPG, PNG, max 5MB]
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

**Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "File upload failed",
  "errors": {
    "photo": ["Photo must be less than 5MB"]
  }
}
```

---

# 3. PROFESSIONAL DETAILS

**6 Endpoints** | Manage professional information and verification

### 3.1 Get Professional Details
**Endpoint:** `GET /partner/professional-details`

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

**Request:**
```
Form-Data:
  id_proof_type: "aadhar"  // Options: aadhar, pan, drivers_license, passport
  id_proof: [document file - PDF, JPG]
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

**Authentication:** Required

**Request:**
```
Form-Data:
  other_proof: [document file - PDF, JPG, PNG]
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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "Cannot submit incomplete profile",
  "errors": {
    "bank_details": ["Bank details are required"]
  }
}
```

---

# 4. SERVICES

**1 Endpoint** | View available cleaning services

### 4.1 Get Available Services
**Endpoint:** `GET /partner/services`

**Authentication:** Not required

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
        },
        {
          "id": 3,
          "duration": 3,
          "unit": "hours",
          "price": 450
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
          "id": 4,
          "duration": 1,
          "unit": "hour",
          "price": 300
        },
        {
          "id": 5,
          "duration": 2,
          "unit": "hours",
          "price": 500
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
          "id": 6,
          "duration": 4,
          "unit": "hours",
          "price": 800
        },
        {
          "id": 7,
          "duration": 8,
          "unit": "hours",
          "price": 1500
        }
      ]
    }
  ]
}
```

---

# 5. HELP & SUPPORT

**3 Endpoints** | Access help resources and support chat

### 5.1 Get Help & Support
**Endpoint:** `GET /partner/help-support`

**Authentication:** Not required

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
      },
      {
        "id": 3,
        "question": "How do I cancel a booking?",
        "answer": "You can cancel up to 2 hours before the scheduled time without penalty."
      },
      {
        "id": 4,
        "question": "How do I withdraw my earnings?",
        "answer": "Go to Earnings > Withdraw to initiate a transfer to your bank account."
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

**Authentication:** Required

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
    },
    {
      "id": 3,
      "message": "1. Complete your profile fully\n2. Maintain response rate above 90%\n3. Get good reviews from customers",
      "sender": "support",
      "created_at": "2026-03-15 10:06:00"
    }
  ]
}
```

---

### 5.3 Send Support Message
**Endpoint:** `POST /partner/support/chat`

**Authentication:** Required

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
    "sender": "partner",
    "created_at": "2026-03-16 10:00:00"
  }
}
```

---

# 6. DASHBOARD

**8 Endpoints** | Dashboard, earnings, and job management

### 6.1 Get Main Dashboard
**Endpoint:** `GET /partner/dashboard`

**Authentication:** Required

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

**Authentication:** Required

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
        "date": "2026-03-12",
        "earnings": 1800.00,
        "jobs": 4
      },
      {
        "date": "2026-03-13",
        "earnings": 0.00,
        "jobs": 0
      },
      {
        "date": "2026-03-14",
        "earnings": 2000.00,
        "jobs": 5
      },
      {
        "date": "2026-03-15",
        "earnings": 1500.00,
        "jobs": 3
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

**Authentication:** Required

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
    },
    {
      "id": 3,
      "amount": 6500.00,
      "date": "2026-03-01 18:00:00",
      "status": "paid",
      "payment_method": "bank_transfer"
    }
  ]
}
```

---

### 6.4 Get Job Requests (Pending Offers)
**Endpoint:** `GET /partner/job-requests`

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

# 7. BOOKING FLOW

**9 Endpoints** | Accept bookings, verify PIN, complete jobs

### 7.1 Update Location (Set Online/Offline)
**Endpoint:** `PUT /partner/location`

**Authentication:** Required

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

**Purpose:** Job Discovery Feed - Get all currently unassigned jobs (partner location is ignored)

**Authentication:** Required

**Query Parameters:**
None

**Notes:**
- Partner `current_latitude` and `current_longitude` are not used for this endpoint.
- Distance/radius filtering is disabled for this endpoint.
- Any booking with `partner_id = NULL` is returned.

**Example Requests:**
```
GET /partner/bookings/nearby
```

**Status Explanation:**
- **Shows ALL statuses** where `partner_id = NULL` (no partner assigned)
- **Any booking without a partner** will appear here regardless of status
- **Possible statuses you'll see:**
  - `pending` - Booking created, waiting for processing
  - `finding` - Actively searching for a partner
  - `accepted` - Partner accepted but not started yet (shouldn't have NULL partner_id)
  - `in_progress` - Job in progress (shouldn't have NULL partner_id)
  - `completed` - Job finished (shouldn't have NULL partner_id)
  - `cancelled` - Booking cancelled
- **Filter Logic:** API shows bookings with `partner_id = NULL` only (status doesn't matter)
- **Note:** Typically only `pending`, `finding`, and sometimes `cancelled` bookings will have `partner_id = NULL`

**API Role for Partner:**
| Aspect | Purpose |
|--------|---------|
| **Job Discovery** | Find all unassigned jobs available to accept |
| **Real-Time Feed** | See new job offers as customers create bookings |
| **Location-Based** | Not used in this endpoint |
| **Decision Making** | Quick info to decide which jobs to accept |
| **Matching Engine** | Core system that connects partners with customers |

**Response (200 OK):**
```json
{
  "success": true,
  "count": 2,
  "data": [
    {
      "booking_id": 101,
      "booking_type": "scheduled",
      "customer_name": "John Doe",
      "customer_photo": "https://example.com/photo.jpg",
      "service": "Cleaning",
      "address": "123 Main Street, Central Mumbai",
      "scheduled_date": "2026-03-17",
      "time_slot": "14:00-16:00",
      "services": [
        {
          "name": "Home Cleaning",
          "quantity": 1
        }
      ],
      "total": 500,
      "distance_km": null,
      "eta_minutes": null,
      "customer_rating": 4.5,
      "status": "finding"
    },
    {
      "booking_id": 102,
      "booking_type": "instant",
      "customer_name": "Jane Smith",
      "customer_photo": null,
      "service": "Cooking",
      "address": "456 Park Road, South Mumbai",
      "scheduled_date": "2026-03-18",
      "time_slot": "10:00-11:00",
      "services": [
        {
          "name": "Cooking",
          "quantity": 1
        }
      ],
      "total": 300,
      "distance_km": null,
      "eta_minutes": null,
      "customer_rating": 4.8,
      "status": "pending"
    }
  ]
}
```

**Status Codes Explanation:**
- **Any status shown** → ✅ **You can accept this job** - No partner assigned yet!
- **No `partner_id`** → ✅ **Available for you** - First to accept gets it!

**Note:** Once a partner accepts, `partner_id` gets assigned and the booking disappears from this feed.

---

### 7.3 Get My Jobs (My Jobs Tab)
**Endpoint:** `GET /partner/bookings/my-jobs`

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Authentication:** Required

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

**Response (400 Bad Request):**
```json
{
  "success": false,
  "message": "Invalid PIN"
}
```

---

### 7.8 Complete Booking (Finish Job)
**Endpoint:** `POST /partner/bookings/{booking_id}/complete`

**Authentication:** Required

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

**Authentication:** Required

**Response (200 OK - PDF):**
```
Binary PDF file download
OR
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

# 8. LOGOUT

**1 Endpoint** | Terminate session

### 8.1 Logout
**Endpoint:** `POST /partner/auth/logout`

**Authentication:** Required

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

# 9. SERVICE PREFERENCES

**2 Endpoints** | Partner can view and toggle which services they offer

### 9.1 Get Service Preferences
**Endpoint:** `GET /partner/service-preferences`

**Authentication:** Required

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Cleaning",
      "category": "Home",
      "image_url": "https://example.com/cleaning.jpg",
      "is_selected": true
    },
    {
      "id": 2,
      "name": "Cooking",
      "category": "Home",
      "image_url": "https://example.com/cooking.jpg",
      "is_selected": false
    },
    {
      "id": 3,
      "name": "Childcare",
      "category": "Care",
      "image_url": "https://example.com/childcare.jpg",
      "is_selected": true
    }
  ]
}
```

---

### 9.2 Update Service Preferences
**Endpoint:** `PUT /partner/service-preferences`

**Authentication:** Required

**Notes:** Send the full array of service IDs the partner wants to offer. Any service NOT in the array will be deselected.

**Request:**
```json
{
  "service_ids": [1, 3]
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Service preferences updated successfully.",
  "data": [
    {
      "id": 1,
      "name": "Cleaning",
      "category": "Home",
      "image_url": "https://example.com/cleaning.jpg",
      "is_selected": true
    },
    {
      "id": 2,
      "name": "Cooking",
      "category": "Home",
      "image_url": "https://example.com/cooking.jpg",
      "is_selected": false
    },
    {
      "id": 3,
      "name": "Childcare",
      "category": "Care",
      "image_url": "https://example.com/childcare.jpg",
      "is_selected": true
    }
  ]
}
```

**Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "service_ids.0": ["The selected service_ids.0 is invalid."]
  }
}
```

---

# 10. BANK ACCOUNT DETAILS

**2 Endpoints** | Partner can add and update their bank account for payment disbursement

> Accessible from: **My Profile → Bank Account Details**  
> Also shown as a checklist item on the **Verification** page

### 10.1 Get Bank Account Details
**Endpoint:** `GET /partner/bank-account`

**Authentication:** Required

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "account_holder_name": "Sunita Devi",
    "bank_name": "ICICI",
    "account_number": "3666788220990",
    "ifsc_code": "766ghhu8999",
    "branch_name": "Bank of Baroda",
    "is_filled": true
  }
}
```

**Response when not yet filled (200 OK):**
```json
{
  "success": true,
  "data": {
    "account_holder_name": null,
    "bank_name": null,
    "account_number": null,
    "ifsc_code": null,
    "branch_name": null,
    "is_filled": false
  }
}
```

---

### 10.2 Add / Update Bank Account Details
**Endpoint:** `PUT /partner/bank-account`

**Authentication:** Required

**Request:**
```json
{
  "account_holder_name": "Sunita Devi",
  "bank_name": "ICICI",
  "account_number": "3666788220990",
  "ifsc_code": "766ghhu8999",
  "branch_name": "Bank of Baroda"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `account_holder_name` | string | ✅ Yes | Full name as on bank account |
| `bank_name` | string | ✅ Yes | Name of the bank |
| `account_number` | string | ✅ Yes | Bank account number |
| `ifsc_code` | string | ✅ Yes | IFSC code of the branch |
| `branch_name` | string | ❌ No | Branch name (optional) |

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Bank account details updated successfully.",
  "data": {
    "account_holder_name": "Sunita Devi",
    "bank_name": "ICICI",
    "account_number": "3666788220990",
    "ifsc_code": "766ghhu8999",
    "branch_name": "Bank of Baroda"
  }
}
```

**Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "account_holder_name": ["The account holder name field is required."],
    "bank_name": ["The bank name field is required."],
    "account_number": ["The account number field is required."],
    "ifsc_code": ["The ifsc code field is required."]
  }
}
```

---

## Common Response Codes

### Success
- **200 OK** - Request successful
- **201 Created** - Resource created successfully

### Client Errors
- **400 Bad Request** - Invalid request parameters
- **401 Unauthorized** - Invalid or missing authentication
- **404 Not Found** - Resource not found
- **409 Conflict** - Resource conflict (e.g., user not found)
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

## Standard Error Messages

### Authentication Errors
```json
{
  "success": false,
  "message": "Invalid or expired OTP"
}
```

```json
{
  "success": false,
  "message": "Partner not registered"
}
```

### Validation Errors
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "phone": ["Phone must be a valid number"],
    "otp": ["OTP is required"]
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

## Quick Reference - Authentication Flow

1. **Send OTP:** `POST /partner/auth/login` with phone number
2. **Verify OTP:** `POST /partner/auth/verify-otp` with phone and OTP
3. **Store Token:** Save the returned `api_token`
4. **Use Token:** Include in Authorization header for all protected requests
5. **Logout:** `POST /partner/auth/logout` when done

---

## Quick Reference - Booking Flow

1. **Check Jobs:** `GET /partner/job-requests` or `GET /partner/bookings/nearby`
2. **View Details:** `GET /partner/bookings/{booking_id}`
3. **Accept:** `POST /partner/bookings/{booking_id}/accept`
4. **Navigate:** Use Google Maps for address
5. **Verify PIN:** `POST /partner/bookings/{booking_id}/verify-pin`
6. **Complete:** `POST /partner/bookings/{booking_id}/complete`
7. **Download:** `GET /partner/bookings/{booking_id}/invoice`

---

## Quick Reference - Earnings

- **Today:** `GET /partner/earnings-today`
- **Overview:** `GET /partner/earnings`
- **Payments:** `GET /partner/earnings/recent-payments`

---

**End of Maid/Partner API Documentation**

Generated: March 16, 2026 | Total Endpoints: ~30
