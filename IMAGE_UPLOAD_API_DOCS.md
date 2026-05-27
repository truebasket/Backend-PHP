# Pronto — Image & File Upload API Documentation

> **Base URL:** `https://apipronto.lioraparis.me`
> **All uploaded files are accessible at:** `https://apipronto.lioraparis.me/public/storage/...`

---

## Table of Contents

1. [User Profile Photo](#1-user-profile-photo)
2. [Partner Profile Photo](#2-partner-profile-photo)
3. [Partner ID Proof (Document Upload)](#3-partner-id-proof)
4. [Partner Other Proof (Document Upload)](#4-partner-other-proof)
5. [Partner Verification Status (with doc info)](#5-partner-verification-status)
6. [Services Images (Admin)](#6-services-images-admin)
7. [Services GET (User & Partner)](#7-services-get-user--partner)
8. [Chat Image Messages (User)](#8-chat-image-messages-user)
9. [Chat Image Messages (Partner)](#9-chat-image-messages-partner)

---

## Auth Headers (Required on all endpoints)

### User APIs
```
Authorization: Bearer pronto_YOUR_TOKEN
Accept: application/json
```

### Partner APIs
```
Authorization: Bearer partner_YOUR_TOKEN
Accept: application/json
```

### Admin APIs
```
Authorization: Bearer ADMIN_TOKEN
Accept: application/json
```

---

## 1. User Profile Photo

### POST — Upload / Replace Profile Photo

```
POST /api/user/profile/photo
```

**Auth:** User token (`pronto_...`)

**Body:** `form-data`

| Key | Type | Required | Description |
|-----|------|----------|-------------|
| `photo` | File | ✅ Yes | Image file (jpeg, png, jpg, gif, webp — max 5MB) |

> ⚠️ In Postman: Body → form-data → change `photo` key type from **Text** to **File**

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Profile photo uploaded successfully",
  "data": {
    "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg",
    "photo_path": "profile_photos/27/photo.jpg",
    "image_url": "public/storage/profile_photos/27/photo.jpg",
    "image": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg"
  }
}
```

**Validation Error `422`:**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "photo": ["The photo field is required."]
  }
}
```

---

### GET — Get User Profile (includes photo)

```
GET /api/user/profile
```

**Auth:** User token (`pronto_...`)

**Body:** None

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 27,
    "name": "John Doe",
    "phone": "9876543210",
    "email": "john@example.com",
    "status": "user",
    "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg",
    "image_url": "public/storage/profile_photos/27/photo.jpg",
    "image": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg",
    "created_at": "2026-05-01T10:00:00.000000Z",
    "updated_at": "2026-05-27T13:00:00.000000Z"
  }
}
```

> `photo_url` is `null` if no photo uploaded yet.

---

### PUT — Update Profile with Optional Photo

```
PUT /api/user/profile
```

**Auth:** User token (`pronto_...`)

**Body:** `form-data`

| Key | Type | Required | Description |
|-----|------|----------|-------------|
| `name` | Text | ❌ No | User's display name |
| `email` | Text | ❌ No | Email address (unique) |
| `phone` | Text | ❌ No | Phone number (unique) |
| `photo` | File | ❌ No | Profile photo (jpeg, png, jpg, gif, webp — max 5MB) |

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Profile updated successfully",
  "data": {
    "id": 27,
    "name": "John Doe",
    "phone": "9876543210",
    "email": "john@example.com",
    "status": "user",
    "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg",
    "image_url": "public/storage/profile_photos/27/photo.jpg",
    "image": "https://apipronto.lioraparis.me/public/storage/profile_photos/27/photo.jpg",
    "updated_at": "2026-05-27T13:00:00.000000Z"
  }
}
```

---

## 2. Partner Profile Photo

### POST — Upload / Replace Partner Photo

```
POST /api/partner/profile/photo
```

**Auth:** Partner token (`partner_...`)

**Body:** `form-data`

| Key | Type | Required | Description |
|-----|------|----------|-------------|
| `photo` | File | ✅ Yes | Image file (jpeg, png, jpg, gif, webp — max 5MB) |

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Photo uploaded successfully",
  "data": {
    "id": 11,
    "photo_path": "profile_photos/partners/partner_11_1779876826.jpg",
    "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/partners/partner_11_1779876826.jpg"
  }
}
```

---

### GET — Get Partner Profile (includes photo)

```
GET /api/partner/profile
```

**Auth:** Partner token (`partner_...`)

**Body:** None

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 11,
    "phone": "9876543210",
    "name": "Ravi Kumar",
    "status": "partner",
    "gender": "Male",
    "age": 28,
    "bio": "Experienced cleaner",
    "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/partners/partner_11_1779876826.jpg",
    "services": [1, 2, 3],
    "rating": 4.5,
    "reviews_count": 12,
    "total_jobs": 30,
    "is_verified": false,
    "created_at": "2026-05-01T10:00:00.000000Z"
  }
}
```

---

### GET — Get Partner Profile Overview (stats page)

```
GET /api/partner/profile/overview
```

**Auth:** Partner token (`partner_...`)

**Body:** None

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "profile": {
      "id": 11,
      "name": "Ravi Kumar",
      "phone": "9876543210",
      "status": "partner",
      "photo_url": "https://apipronto.lioraparis.me/public/storage/profile_photos/partners/partner_11_1779876826.jpg",
      "rating": 4.5,
      "reviews_count": 12
    },
    "quick_stats": {
      "jobs_done": 30,
      "experience": "2 years",
      "earnings": 15000.00,
      "currency": "₹"
    },
    "account_settings": [
      { "key": "personal_information", "title": "Personal Information", "action_api": "/api/partner/profile", "method": "PUT" },
      { "key": "document_verification", "title": "Document & Verification", "action_api": "/api/partner/verification-status", "method": "GET" }
    ]
  }
}
```

---

## 3. Partner ID Proof

### POST — Upload ID Proof (Aadhaar / Voter ID / Passport)

```
POST /api/partner/professional-details/id-proof
```

**Auth:** Partner token (`partner_...`)

**Body:** `form-data`

| Key | Type | Required | Allowed Values |
|-----|------|----------|----------------|
| `id_proof` | File | ✅ Yes | Image only (jpeg, png, jpg — max 5MB) |
| `id_proof_type` | Text | ✅ Yes | `passport` \| `aadhar` \| `voter_id` |

**Example body:**
```
id_proof      → [select file]
id_proof_type → aadhar
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "ID proof uploaded successfully",
  "data": {
    "id_proof_path": "profile_documents/partners/id_proof/id_proof_11_1779876826.jpg",
    "id_proof_url": "https://apipronto.lioraparis.me/public/storage/profile_documents/partners/id_proof/id_proof_11_1779876826.jpg",
    "id_proof_type": "aadhar"
  }
}
```

**Validation Error `422`:**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "id_proof": ["The id proof field is required."],
    "id_proof_type": ["The selected id proof type is invalid."]
  }
}
```

---

## 4. Partner Other Proof

### POST — Upload Address Proof (Utility Bill / Bank Statement)

```
POST /api/partner/professional-details/other-proof
```

**Auth:** Partner token (`partner_...`)

**Body:** `form-data`

| Key | Type | Required | Allowed Values |
|-----|------|----------|----------------|
| `other_proof` | File | ✅ Yes | pdf, jpg, jpeg, png — max 5MB |
| `other_proof_type` | Text | ✅ Yes | `utility_bill` \| `bank_statement` |

**Example body:**
```
other_proof      → [select file]
other_proof_type → utility_bill
```

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Other proof uploaded successfully",
  "data": {
    "other_proof_path": "profile_documents/partners/other_proof/other_proof_11_1779876826.pdf",
    "other_proof_url": "https://apipronto.lioraparis.me/public/storage/profile_documents/partners/other_proof/other_proof_11_1779876826.pdf",
    "other_proof_type": "utility_bill"
  }
}
```

---

## 5. Partner Verification Status

### GET — Get Verification Status (includes doc info)

```
GET /api/partner/verification-status
```

**Auth:** Partner token (`partner_...`)

**Body:** None

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "overall_status": "pending",
    "is_verified": false,
    "profile_submitted": true,
    "profile_submitted_at": "2026-05-27 13:00:00",
    "is_ready_to_accept_bookings": false,
    "header": {
      "title": "Verification in Progress",
      "subtitle": "Estimated completion: 24-48 hours",
      "estimated_completion": "24-48 hours",
      "description": "Our team is carefully reviewing your documents."
    },
    "checklist": [
      {
        "key": "identity_proof",
        "label": "Identity Proof (Aadhar/Voter ID)",
        "status": "under_review",
        "uploaded": true,
        "doc_type": "aadhar"
      },
      {
        "key": "address_proof",
        "label": "Address Proof",
        "status": "under_review",
        "uploaded": true,
        "doc_type": "utility_bill"
      },
      {
        "key": "background_check",
        "label": "Background Check",
        "status": "pending",
        "uploaded": false,
        "doc_type": null
      },
      {
        "key": "bank_account",
        "label": "Bank Account Details",
        "status": "filled",
        "uploaded": true,
        "action_api": "/api/partner/bank-account",
        "method": "PUT"
      }
    ],
    "banner": {
      "type": "warning",
      "title": "Verification Pending",
      "message": "Our team is reviewing your documents. It usually takes 12-24 hours."
    }
  }
}
```

---

## 6. Services Images (Admin)

### POST — Create Service with Image

```
POST /api/admin/services
```

**Auth:** Admin token

**Body:** `form-data`

| Key | Type | Required | Description |
|-----|------|----------|-------------|
| `name` | Text | ✅ Yes | Service name |
| `category` | Text | ✅ Yes | Category name |
| `price` | Text | ✅ Yes | Base price (numeric) |
| `duration` | Text | ✅ Yes | Base duration in minutes |
| `image` | File | ❌ No | Service image (jpg, jpeg, png, webp — max 2MB) |
| `description` | Text | ❌ No | Service description |
| `is_active` | Text | ❌ No | `true` or `false` (default: `true`) |
| `duration_min` | Text | ❌ No | Min bookable duration (default: 30) |
| `duration_max` | Text | ❌ No | Max bookable duration (default: 360) |
| `duration_step` | Text | ❌ No | Duration step in minutes (default: 30) |
| `duration_unit` | Text | ❌ No | Unit label (default: `Minutes`) |

**Success Response `201`:**
```json
{
  "success": true,
  "message": "Service created successfully.",
  "data": {
    "id": 5,
    "name": "Home Cleaning",
    "category": "Cleaning",
    "price": 299,
    "duration": 60,
    "image_url": "https://apipronto.lioraparis.me/public/storage/services/abc123.jpg",
    "is_active": true
  }
}
```

---

### PUT — Update Service Image

```
PUT /api/admin/services/{id}
```

**Auth:** Admin token

**Body:** `form-data`

| Key | Type | Required | Description |
|-----|------|----------|-------------|
| `image` | File | ❌ No | New image to replace existing (jpg, jpeg, png, webp — max 2MB) |
| `name` | Text | ❌ No | Update service name |
| `price` | Text | ❌ No | Update price |

**Success Response `200`:**
```json
{
  "success": true,
  "message": "Service updated successfully.",
  "data": {
    "id": 5,
    "name": "Home Cleaning",
    "image_url": "https://apipronto.lioraparis.me/public/storage/services/newimage.jpg"
  }
}
```

---

## 7. Services GET (User & Partner)

### GET — Get All Services

```
GET /api/services
GET /api/services?category=Cleaning
GET /api/services?limit=20&page=1
```

**Auth:** User token (`pronto_...`)  
*(Use `Bearer partner_...` for partner app — same endpoint: `GET /api/partner/services`)*

**Optional Query Params:**

| Param | Example | Description |
|-------|---------|-------------|
| `category` | `Cleaning` | Filter by category |
| `limit` | `20` | Per page (default: 10) |
| `page` | `1` | Page number |

**Success Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Home Cleaning",
      "category": "Cleaning",
      "description": "Professional cleaning service",
      "price": 299,
      "rating": 4.5,
      "reviews_count": 120,
      "duration": 60,
      "duration_min": 30,
      "duration_max": 360,
      "duration_step": 30,
      "duration_unit": "Minutes",
      "image_url": "public/storage/services/abc.jpg",
      "image": "https://apipronto.lioraparis.me/public/storage/services/abc.jpg",
      "is_active": true
    }
  ],
  "pagination": {
    "from": 1,
    "to": 10,
    "total": 15,
    "per_page": 10,
    "current_page": 1,
    "last_page": 2
  }
}
```

---

### GET — Get Single Service

```
GET /api/services/{id}
```

**Auth:** User token (`pronto_...`)

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Home Cleaning",
    "category": "Cleaning",
    "description": "Professional cleaning service",
    "price": 299,
    "rating": 4.5,
    "reviews_count": 120,
    "duration": 60,
    "duration_min": 30,
    "duration_max": 360,
    "duration_step": 30,
    "duration_unit": "Minutes",
    "image_url": "public/storage/services/abc.jpg",
    "image": "https://apipronto.lioraparis.me/public/storage/services/abc.jpg",
    "is_active": true,
    "includes": ["Mopping", "Dusting", "Vacuuming"],
    "does_not_include": ["Dishes", "Laundry"],
    "how_its_done": ["Step 1: Arrive on time", "Step 2: Inspect and clean"],
    "durations": [
      { "duration": "30 min", "duration_minutes": 30, "price": 149.50 },
      { "duration": "1 hr",   "duration_minutes": 60, "price": 299.00 },
      { "duration": "2 hr",   "duration_minutes": 120, "price": 598.00 },
      { "duration": "3 hr",   "duration_minutes": 180, "price": 897.00 }
    ],
    "created_at": "2026-05-01T10:00:00.000000Z",
    "updated_at": "2026-05-27T13:00:00.000000Z"
  }
}
```

---

### GET — Get Service Durations with Prices

```
GET /api/services/{id}/durations
```

**Auth:** User token (`pronto_...`)

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "service_id": 1,
    "service_name": "Home Cleaning",
    "base_price": 299,
    "base_duration": 60,
    "duration_min": 30,
    "duration_max": 360,
    "duration_step": 30,
    "duration_unit": "Minutes",
    "durations": [
      { "duration": "30 min", "duration_minutes": 30,  "price": 149.50 },
      { "duration": "1 hr",   "duration_minutes": 60,  "price": 299.00 },
      { "duration": "2 hr",   "duration_minutes": 120, "price": 598.00 },
      { "duration": "3 hr",   "duration_minutes": 180, "price": 897.00 },
      { "duration": "4 hr",   "duration_minutes": 240, "price": 1196.00 }
    ]
  }
}
```

---

## 8. Chat Image Messages (User)

### POST — Send Image in Chat

```
POST /api/chats/{chat_id}/messages
```

**Auth:** User token (`pronto_...`)

**Body:** `form-data`

| Key | Type | Required | Allowed Values |
|-----|------|----------|----------------|
| `message_type` | Text | ✅ Yes | `text` \| `image` |
| `message` | Text | ✅ Yes (for text) | Text message content |
| `file` | File | ✅ Yes (for image) | Image file (jpeg, png, jpg — max 5MB) |

**For text message:**
```
message_type → text
message      → Hello, when will you arrive?
```

**For image message:**
```
message_type → image
file         → [select image file]
message      → (optional caption)
```

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 45,
    "chat_id": 12,
    "sender_type": "user",
    "message_type": "image",
    "message": "[Image]",
    "file_url": "https://apipronto.lioraparis.me/public/storage/chats/messages/abc123.jpg",
    "file_path": "chats/messages/abc123.jpg",
    "is_read": false,
    "created_at": "2026-05-27T13:00:00.000000Z"
  }
}
```

---

## 9. Chat Image Messages (Partner)

### POST — Partner Send Image in Chat

```
POST /api/partner/chats/{chat_id}/messages
```

**Auth:** Partner token (`partner_...`)

**Body:** `form-data` — same as User chat above

| Key | Type | Required | Allowed Values |
|-----|------|----------|----------------|
| `message_type` | Text | ✅ Yes | `text` \| `image` |
| `message` | Text | ✅ Yes (for text) | Text content |
| `file` | File | ✅ Yes (for image) | Image file (max 5MB) |

**Success Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 46,
    "chat_id": 12,
    "sender_type": "partner",
    "message_type": "image",
    "message": "[Image]",
    "file_url": "https://apipronto.lioraparis.me/public/storage/chats/messages/xyz789.jpg",
    "file_path": "chats/messages/xyz789.jpg",
    "is_read": false,
    "created_at": "2026-05-27T13:00:00.000000Z"
  }
}
```

---

## Quick Reference Table

| # | Endpoint | Method | Auth | Has File Upload |
|---|----------|--------|------|-----------------|
| 1 | `/api/user/profile` | `GET` | User | ❌ |
| 2 | `/api/user/profile` | `PUT` | User | ✅ optional photo |
| 3 | `/api/user/profile/photo` | `POST` | User | ✅ photo |
| 4 | `/api/partner/profile` | `GET` | Partner | ❌ |
| 5 | `/api/partner/profile/overview` | `GET` | Partner | ❌ |
| 6 | `/api/partner/profile/photo` | `POST` | Partner | ✅ photo |
| 7 | `/api/partner/professional-details/id-proof` | `POST` | Partner | ✅ id_proof |
| 8 | `/api/partner/professional-details/other-proof` | `POST` | Partner | ✅ other_proof |
| 9 | `/api/partner/verification-status` | `GET` | Partner | ❌ |
| 10 | `/api/services` | `GET` | User | ❌ |
| 11 | `/api/services/{id}` | `GET` | User | ❌ |
| 12 | `/api/services/{id}/durations` | `GET` | User | ❌ |
| 13 | `/api/partner/services` | `GET` | Partner | ❌ |
| 14 | `/api/admin/services` | `POST` | Admin | ✅ image optional |
| 15 | `/api/admin/services/{id}` | `PUT` | Admin | ✅ image optional |
| 16 | `/api/chats/{chat_id}/messages` | `POST` | User | ✅ file (if image type) |
| 17 | `/api/partner/chats/{chat_id}/messages` | `POST` | Partner | ✅ file (if image type) |

---

## File Storage Paths on Server

| Type | Stored At (cPanel) | Accessible URL |
|------|-------------------|----------------|
| User profile photos | `public/storage/profile_photos/{user_id}/` | `/public/storage/profile_photos/{user_id}/filename.jpg` |
| Partner profile photos | `public/storage/profile_photos/partners/` | `/public/storage/profile_photos/partners/filename.jpg` |
| Partner ID proof | `public/storage/profile_documents/partners/id_proof/` | `/public/storage/profile_documents/partners/id_proof/filename.jpg` |
| Partner other proof | `public/storage/profile_documents/partners/other_proof/` | `/public/storage/profile_documents/partners/other_proof/filename.pdf` |
| Service images | `public/storage/services/` | `/public/storage/services/filename.jpg` |
| Chat images | `public/storage/chats/messages/` | `/public/storage/chats/messages/filename.jpg` |

---

*Last updated: May 2026*
