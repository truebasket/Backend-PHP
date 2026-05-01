# Admin Verification and Partner Earnings API

Version: 1.0  
Last Updated: April 6, 2026

---

## Overview

This document contains only the newly added Admin APIs for:
1. Partner document verification workflow
2. Partner earnings visibility

Base URL:
http://localhost:8000/api/admin

Authentication:
Bearer admin token required for all endpoints.

Headers:
Authorization: Bearer admin_{token}
Accept: application/json
Content-Type:
- application/json
- multipart/form-data (also supported for PUT verify-documents)

---

## 1) Verification Queue

Endpoint:
GET /admin/maids/verifications

Purpose:
Returns partner profiles submitted for verification, including uploaded document links.

Query Parameters (optional):
- search: string (partner name or phone)
- status: verified | pending | incomplete
- page: number (default 1)

Example Request:
GET /api/admin/maids/verifications?search=priya&status=pending&page=1

Example Response (200):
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

## 2) Verification Details (Single Partner)

Endpoint:
GET /admin/maids/{maid_id}/verification

Purpose:
Returns full verification details for one partner, including all uploaded document URLs and current verification state.

Example Request:
GET /api/admin/maids/1/verification

Example Response (200):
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

## 3) Verify Partner Documents

Endpoint:
PUT /admin/maids/{maid_id}/verify-documents

Purpose:
Admin verifies or rejects uploaded partner documents.

Request Body:
```json
{
  "document_type": "all",
  "verified": true,
  "notes": "All documents reviewed and approved"
}
```

Allowed document_type values:
- aadhar
- passport
- voter_id
- utility_bill
- bank_statement
- all

Example Response (200):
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

Possible Error (422):
```json
{
  "success": false,
  "message": "No documents uploaded by this partner yet."
}
```

Note:
Once this is successful, partner app verification status APIs will reflect the updated admin verification flags.

---

## 4) All Partner Earnings

Endpoint:
GET /admin/maids/earnings

Purpose:
Admin can view earnings of all partners with summary totals, filters, sorting, and pagination.

Query Parameters (optional):
- date_from: YYYY-MM-DD
- date_to: YYYY-MM-DD
- search: string (partner name or phone)
- status: active | inactive
- sort_by: name | created_at | total_earnings | total_completed_jobs | last_completed_at
- sort_dir: asc | desc
- page: number

Example Request:
GET /api/admin/maids/earnings?date_from=2026-03-01&date_to=2026-03-31&search=&status=active&sort_by=total_earnings&sort_dir=desc&page=1

Example Response (200):
```json
{
  "success": true,
  "summary": {
    "period_from": "2026-03-01",
    "period_to": "2026-03-31",
    "partners_with_earnings": 24,
    "total_completed_jobs": 430,
    "total_earnings": 245000,
    "currency": "INR"
  },
  "data": [
    {
      "partner_id": 1,
      "name": "Priya Sharma",
      "phone": "9876543220",
      "status": "active",
      "is_verified": true,
      "total_completed_jobs": 45,
      "total_earnings": 32500,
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

## 5) Single Partner Earnings

Endpoint:
GET /admin/maids/{maid_id}/earnings

Purpose:
Admin can view earnings summary for a specific partner in a selected date range.

Query Parameters (optional):
- date_from: YYYY-MM-DD
- date_to: YYYY-MM-DD

Example Request:
GET /api/admin/maids/1/earnings?date_from=2026-03-01&date_to=2026-03-16

Example Response (200):
```json
{
  "success": true,
  "data": {
    "maid_id": 1,
    "period_from": "2026-03-01",
    "period_to": "2026-03-16",
    "total_earnings": 5500,
    "currency": "INR"
  }
}
```

---

## Route List

- GET /api/admin/maids/verifications
- GET /api/admin/maids/{maid_id}/verification
- PUT /api/admin/maids/{maid_id}/verify-documents
- GET /api/admin/maids/earnings
- GET /api/admin/maids/{maid_id}/earnings

---

## Validation and Testing Status

Implemented and tested locally using the automated smoke script:
- scripts/test_admin_verification_earnings.php

Smoke test result:
- all_passed: true
- all 5 endpoints returned success responses
