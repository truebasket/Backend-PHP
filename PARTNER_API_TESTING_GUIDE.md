# Pronto Partner/Maid API Testing Guide

**Base URL:** `http://127.0.0.1:8000/api`  
**Database:** `pronto`  
**OTP (Static for Testing):** `123456`

---

## 1. Partner Authentication Endpoints

### 1.1 Login (Generate OTP)
**Method:** `POST`  
**Endpoint:** `/partner/auth/login`  
**Auth:** None (Public)

**Request Body:**
```json
{
  "phone": "9876543211"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543211",
    "otp_expires_at": "2026-03-05 12:15:45"
  }
}
```

---

### 1.2 Verify OTP (Get Bearer Token)
**Method:** `POST`  
**Endpoint:** `/partner/auth/verify-otp`  
**Auth:** None (Public)

**Request Body:**
```json
{
  "phone": "9876543211",
  "otp": "123456"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP verified successfully",
  "data": {
    "phone": "9876543211",
    "api_token": "partner_a1b2c3d4e5f6",
    "message": "Use this token in Authorization header as: Bearer partner_a1b2c3d4e5f6"
  }
}
```

---

### 1.3 Resend OTP
**Method:** `POST`  
**Endpoint:** `/partner/auth/resend-otp`  
**Auth:** None (Public)

**Request Body:**
```json
{
  "phone": "9876543211"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP resent successfully",
  "data": {
    "phone": "9876543211",
    "otp_expires_at": "2026-03-05 12:25:45"
  }
}
```

---

### 1.4 Logout
**Method:** `POST`  
**Endpoint:** `/partner/auth/logout`  
**Auth:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer partner_a1b2c3d4e5f6
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

## 2. Partner Profile Endpoints

### 2.1 Get Profile
**Method:** `GET`  
**Endpoint:** `/partner/profile`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "phone": "9876543211",
    "name": "Priya Singh",
    "gender": "Female",
    "age": 28,
    "bio": "Professional house cleaner",
    "photo_url": "http://127.0.0.1:8000/storage/profile_photos/partners/priya_singh_1234567890.jpg",
    "services": [1, 3, 5],
    "rating": 4.8,
    "reviews_count": 125,
    "total_jobs": 342,
    "is_verified": true,
    "is_active": true
  }
}
```

---

### 2.2 Update Profile
**Method:** `PUT`  
**Endpoint:** `/partner/profile`  
**Auth:** Required (Bearer Token)

**Request Body:**
```json
{
  "name": "Priya Singh",
  "gender": "Female",
  "age": 28,
  "bio": "Professional house cleaner with 5 years experience",
  "services": [1, 3, 5]
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 1,
    "name": "Priya Singh",
    "gender": "Female",
    "age": 28,
    "bio": "Professional house cleaner with 5 years experience",
    "services": [1, 3, 5]
  }
}
```

---

### 2.3 Upload Profile Photo
**Method:** `POST`  
**Endpoint:** `/partner/profile/photo`  
**Auth:** Required (Bearer Token)  
**Content-Type:** `multipart/form-data`

**Request Body:**
- Form Key: `photo`
- Value: Select image file (JPG, PNG, GIF)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Photo uploaded successfully",
  "data": {
    "photo_path": "profile_photos/partners/priya_singh_1234567890.jpg",
    "photo_url": "http://127.0.0.1:8000/storage/profile_photos/partners/priya_singh_1234567890.jpg"
  }
}
```

---

## 3. Professional Details Endpoints

### 3.1 Get Professional Details
**Method:** `GET`  
**Endpoint:** `/partner/professional-details`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "experience": "5 years",
    "available_days": ["M", "T", "W", "T", "F"],
    "preferred_time_slots": ["Morning", "Afternoon"],
    "preferred_working_area": "Agra, Malviya nagar",
    "is_professional_complete": true
  }
}
```

---

### 3.2 Update Professional Details
**Method:** `PUT`  
**Endpoint:** `/partner/professional-details`  
**Auth:** Required (Bearer Token)

**Request Body:**
```json
{
  "experience": "5 years",
  "available_days": ["M", "T", "W", "T", "F"],
  "preferred_time_slots": ["Morning", "Afternoon"],
  "preferred_working_area": "Agra, Malviya nagar"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Professional details updated successfully",
  "data": {
    "experience": "5 years",
    "available_days": ["M", "T", "W", "T", "F"],
    "preferred_time_slots": ["Morning", "Afternoon"],
    "preferred_working_area": "Agra, Malviya nagar",
    "is_professional_complete": true
  }
}
```

**Validation Error (422):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "experience": ["The experience field is required"],
    "available_days": ["The available_days field is required"],
    "preferred_time_slots": ["The preferred_time_slots field is required"],
    "preferred_working_area": ["The preferred_working_area field is required"]
  }
}
```

**Field Specifications:**
- `experience`: Any string (e.g., "5 years", "10+ years", "Beginner")
- `available_days`: Array of day codes from: ["M", "T", "W", "T", "F", "S", "S"]
- `preferred_time_slots`: Array of time slots from: ["Morning", "Afternoon", "Night"]
- `preferred_working_area`: Location string (e.g., "Agra, Malviya nagar")

---

### 3.3 Upload ID Proof
**Method:** `POST`  
**Endpoint:** `/partner/professional-details/id-proof`  
**Auth:** Required (Bearer Token)  
**Content-Type:** `multipart/form-data`

**Request Body:**
- Form Key: `id_proof` - Image file (JPG, PNG, GIF, BMP)
- Form Key: `id_proof_type` - One of: "passport", "aadhar", "voter_id"

**Examples in Postman:**
```
id_proof: [Select image file]
id_proof_type: aadhar
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "ID proof uploaded successfully",
  "data": {
    "id_proof_path": "profile_documents/partners/id_proof_1_1234567890.jpg",
    "id_proof_url": "http://127.0.0.1:8000/storage/profile_documents/partners/id_proof_1_1234567890.jpg",
    "id_proof_type": "aadhar"
  }
}
```

---

### 3.4 Upload Other Proof (Utility Bill / Bank Statement)
**Method:** `POST`  
**Endpoint:** `/partner/professional-details/other-proof`  
**Auth:** Required (Bearer Token)  
**Content-Type:** `multipart/form-data`

**Request Body:**
- Form Key: `other_proof` - File (PDF, JPG, PNG, JPEG)
- Form Key: `other_proof_type` - One of: "utility_bill", "bank_statement"

**Examples in Postman:**
```
other_proof: [Select PDF or image file]
other_proof_type: utility_bill
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Other proof uploaded successfully",
  "data": {
    "other_proof_path": "profile_documents/partners/other_proof_1_1234567890.pdf",
    "other_proof_url": "http://127.0.0.1:8000/storage/profile_documents/partners/other_proof_1_1234567890.pdf",
    "other_proof_type": "utility_bill"
  }
}
```

---

### 3.5 Update Emergency Contact
**Method:** `PUT`  
**Endpoint:** `/partner/professional-details/emergency-contact`  
**Auth:** Required (Bearer Token)

**Request Body:**
```json
{
  "emergency_contact": "9876543210"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Emergency contact updated successfully",
  "data": {
    "emergency_contact": "9876543210"
  }
}
```

---

### 3.6 Get Verification Status
**Method:** `GET`  
**Endpoint:** `/partner/verification-status`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "profile_complete": true,
    "professional_details_complete": true,
    "documents_uploaded": {
      "id_proof": true,
      "other_proof": true,
      "emergency_contact": true
    },
    "overall_verification_status": "Verified",
    "is_ready_to_accept_bookings": true
  }
}
```

---

## 4. Dashboard/Homepage Endpoints

### 4.1 Get Dashboard (Homepage Stats)
**Method:** `GET`  
**Endpoint:** `/partner/dashboard`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "greeting": "Hello, Priya Singh",
    "profile": {
      "name": "Priya Singh",
      "photo_url": "http://127.0.0.1:8000/storage/profile_photos/partners/priya_singh.jpg",
      "is_verified": true
    },
    "stats": {
      "rating": 4.9,
      "reviews_count": 125,
      "total_jobs": 342,
      "earnings_today": 1200.00,
      "response_rate": 95,
      "acceptance_rate": 92
    },
    "verification_status": {
      "is_verified": true,
      "is_professional_complete": true,
      "is_id_verified": true
    }
  }
}
```

---

### 4.2 Get Job Requests (New Requests - Pending)
**Method:** `GET`  
**Endpoint:** `/partner/job-requests`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "count": 2,
  "data": [
    {
      "id": 1,
      "booking_id": 1,
      "customer_name": "Mrs. Sharma",
      "customer_photo": "http://127.0.0.1:8000/storage/profile_photos/users/sharma.jpg",
      "service_name": "Deep Cleaning",
      "price": 450.00,
      "location": "Sector 45, Gurgaon",
      "duration": "2 hrs",
      "requested_date": "2026-03-05",
      "requested_time": "14:00",
      "starts_in": "2026-03-05",
      "status": "pending"
    },
    {
      "id": 2,
      "booking_id": 2,
      "customer_name": "Mrs. Gupta",
      "customer_photo": "http://127.0.0.1:8000/storage/profile_photos/users/gupta.jpg",
      "service_name": "Cooking Service",
      "price": 350.00,
      "location": "Sector 50, Gurgaon",
      "duration": "1.5 hrs",
      "requested_date": "2026-03-06",
      "requested_time": "18:00",
      "starts_in": "2026-03-06",
      "status": "pending"
    }
  ]
}
```

---

### 4.3 Get Upcoming Jobs (Confirmed/In Progress)
**Method:** `GET`  
**Endpoint:** `/partner/upcoming-jobs`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "count": 2,
  "data": [
    {
      "id": 1,
      "booking_id": 1,
      "date": "2026-03-05",
      "day": "Wed",
      "time": "14:00",
      "service_name": "Cooking Service",
      "location": "Sector 45, Gurgaon",
      "customer_name": "Mrs. Gupta",
      "customer_photo": "http://127.0.0.1:8000/storage/profile_photos/users/gupta.jpg",
      "address": "123, XYZ Apartment, Sector 45, Gurgaon, 122001",
      "price": 500.00,
      "status": "Confirmed",
      "status_color": "green"
    },
    {
      "id": 2,
      "booking_id": 2,
      "date": "2026-03-05",
      "day": "Wed",
      "time": "17:00",
      "service_name": "Cooking Service",
      "location": "Sector 45, Gurgaon",
      "customer_name": "Mrs. Gupta",
      "customer_photo": "http://127.0.0.1:8000/storage/profile_photos/users/gupta.jpg",
      "address": "123, XYZ Apartment, Sector 45, Gurgaon, 122001",
      "price": 500.00,
      "status": "Confirmed",
      "status_color": "green"
    }
  ]
}
```

---

### 4.4 Accept Job Request
**Method:** `POST`  
**Endpoint:** `/partner/job-requests/{booking_id}/accept`  
**Auth:** Required (Bearer Token)

**URL Example:** `/partner/job-requests/1/accept`

**Request Body:** (Empty)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Job request accepted successfully",
  "data": {
    "booking_id": 1,
    "status": "confirmed"
  }
}
```

---

### 4.5 Reject Job Request
**Method:** `POST`  
**Endpoint:** `/partner/job-requests/{booking_id}/reject`  
**Auth:** Required (Bearer Token)

**URL Example:** `/partner/job-requests/1/reject`

**Request Body:**
```json
{
  "reason": "Not available at that time"
}
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Job request rejected successfully",
  "data": {
    "booking_id": 1,
    "status": "rejected"
  }
}
```

**Note:** `reason` field is optional.

---

### 4.6 Get Earnings Today
**Method:** `GET`  
**Endpoint:** `/partner/earnings-today`  
**Auth:** Required (Bearer Token)

**Expected Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "earnings_today": 1200.00,
    "currency": "₹"
  }
}
```

---

## 5. Complete Testing Workflow

### Step 1: Partner Registration & OTP
```
1. POST /partner/auth/login
   Body: { "phone": "9876543211" }
   Response: OTP expires at time
   
   Check logs: storage/logs/laravel.log for OTP: 123456
```

### Step 2: Verify OTP & Get Token
```
2. POST /partner/auth/verify-otp
   Body: { "phone": "9876543211", "otp": "123456" }
   Response: api_token = partner_xxxxx
   
   Save token for all protected routes
```

### Step 3: Setup Basic Profile
```
3. PUT /partner/profile
   Headers: Authorization: Bearer partner_xxxxx
   Body:
   {
     "name": "Priya Singh",
     "gender": "Female",
     "age": 28,
     "bio": "Professional house cleaner",
     "services": [1, 3, 5]
   }
```

### Step 4: Upload Profile Photo
```
4. POST /partner/profile/photo
   Headers: Authorization: Bearer partner_xxxxx
   Form Data: photo = [select image file]
```

### Step 5: Update Professional Details
```
5. PUT /partner/professional-details
   Headers: Authorization: Bearer partner_xxxxx
   Body:
   {
     "experience": "5 years",
     "available_days": ["M", "T", "W", "T", "F"],
     "preferred_time_slots": ["Morning", "Afternoon"],
     "preferred_working_area": "Agra, Malviya nagar"
   }
```

### Step 6: Upload ID Proof
```
6. POST /partner/professional-details/id-proof
   Headers: Authorization: Bearer partner_xxxxx
   Form Data:
   - id_proof = [select image]
   - id_proof_type = aadhar
```

### Step 7: Upload Other Proof
```
7. POST /partner/professional-details/other-proof
   Headers: Authorization: Bearer partner_xxxxx
   Form Data:
   - other_proof = [select PDF/image]
   - other_proof_type = utility_bill
```

### Step 8: Update Emergency Contact
```
8. PUT /partner/professional-details/emergency-contact
   Headers: Authorization: Bearer partner_xxxxx
   Body: { "emergency_contact": "9876543210" }
```

### Step 9: Check Verification Status
```
9. GET /partner/verification-status
   Headers: Authorization: Bearer partner_xxxxx
   Response: All checklist items
```

### Step 10: View Dashboard
```
10. GET /partner/dashboard
    Headers: Authorization: Bearer partner_xxxxx
    Response: Stats, rating, earnings
```

### Step 11: Check Job Requests
```
11. GET /partner/job-requests
    Headers: Authorization: Bearer partner_xxxxx
    Response: Pending bookings
```

### Step 12: Check Upcoming Jobs
```
12. GET /partner/upcoming-jobs
    Headers: Authorization: Bearer partner_xxxxx
    Response: Confirmed/in-progress bookings
```

### Step 13: Accept/Reject Jobs
```
13a. POST /partner/job-requests/1/accept
     Headers: Authorization: Bearer partner_xxxxx
     
13b. POST /partner/job-requests/2/reject
     Headers: Authorization: Bearer partner_xxxxx
     Body: { "reason": "Not available" }
```

### Step 14: Check Earnings
```
14. GET /partner/earnings-today
    Headers: Authorization: Bearer partner_xxxxx
    Response: Today's earnings
```

### Step 15: Logout
```
15. POST /partner/auth/logout
    Headers: Authorization: Bearer partner_xxxxx
    Response: Successfully logged out
```

---

## 6. Postman Collection Setup

### Environment Variables
```
partner_base_url = http://127.0.0.1:8000/api
partner_phone = 9876543211
partner_otp = 123456
partner_token = (auto-set after verify-otp)
```

### Test Script for Verify OTP (Auto-save Token)
Add to Tests tab:
```javascript
if (pm.response.code === 200) {
    var jsonData = pm.response.json();
    pm.environment.set("partner_token", jsonData.data.api_token);
}
```

### Authorization for Protected Endpoints
- Type: Bearer Token
- Token: `{{partner_token}}`

---

## 7. API Summary

| Category | Endpoint | Method | Auth | Purpose |
|----------|----------|--------|------|---------|
| **Authentication** | /partner/auth/login | POST | No | Generate OTP |
| | /partner/auth/verify-otp | POST | No | Get Bearer token |
| | /partner/auth/resend-otp | POST | No | Resend OTP |
| | /partner/auth/logout | POST | Yes | Logout |
| **Profile** | /partner/profile | GET | Yes | Get profile |
| | /partner/profile | PUT | Yes | Update profile |
| | /partner/profile/photo | POST | Yes | Upload photo |
| **Professional** | /partner/professional-details | GET | Yes | Get details |
| | /partner/professional-details | PUT | Yes | Update details |
| | /partner/professional-details/id-proof | POST | Yes | Upload ID |
| | /partner/professional-details/other-proof | POST | Yes | Upload proof |
| | /partner/professional-details/emergency-contact | PUT | Yes | Update contact |
| | /partner/verification-status | GET | Yes | Check status |
| **Dashboard** | /partner/dashboard | GET | Yes | Get stats |
| | /partner/job-requests | GET | Yes | New requests |
| | /partner/upcoming-jobs | GET | Yes | Confirmed jobs |
| | /partner/job-requests/{id}/accept | POST | Yes | Accept job |
| | /partner/job-requests/{id}/reject | POST | Yes | Reject job |
| | /partner/earnings-today | GET | Yes | Today's earnings |

**Total Partner Endpoints: 19**

---

## 8. Common Field Values

### Days of Week
```
"M" = Monday
"T" = Tuesday (appears twice for other Tuesday slot if needed)
"W" = Wednesday
"F" = Friday
"S" = Saturday
```

### Time Slots
```
"Morning" = 6:00 AM - 12:00 PM
"Afternoon" = 12:00 PM - 5:00 PM
"Night" = 5:00 PM - 9:00 PM
```

### ID Proof Types
```
"passport" = Passport
"aadhar" = Aadhar Card
"voter_id" = Voter ID Card
```

### Other Proof Types
```
"utility_bill" = Utility Bill
"bank_statement" = Bank Statement
```

### Service IDs (Available Services)
```
SELECT id, name FROM services;
```

---

## 9. Troubleshooting

### 401 Unauthorized
- Token format must be: `Bearer partner_xxxxx`
- Token may have expired - re-login to get new token
- Check if partner exists - run login first

### 422 Validation Error
- Verify all required fields are provided
- Check field values are in allowed options
- Verify phone format (10 digits)
- Verify service IDs exist

### 404 Not Found
- Clear route cache: `php artisan route:clear`
- Verify endpoint URL matches available routes
- Check if migration was run: `php artisan migrate:status`

### File Upload Issues
- File must be in allowed format
- File size must be less than 5MB
- Check storage permissions: `chmod -R 755 storage/`
- Run `php artisan storage:link` if URLs return 404

---

## 10. Database Verification

### Check Partners Table
```sql
SELECT * FROM partners;
```

### View All Partner Fields
```sql
DESC partners;
```

### Check Bookings for Partner
```sql
SELECT * FROM bookings WHERE partner_id = 1;
```

---

**Last Updated:** 2026-03-05  
**API Version:** 2.0 (With Professional Details)  
**Total Endpoints:** 19 Partner + 21 User = 40 Total  
**Status:** Ready for Full Testing
