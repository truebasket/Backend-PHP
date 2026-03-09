# Pronto Authentication API - Step-by-Step Testing Guide

## 📋 Overview

This guide covers **complete API testing** for the Pronto authentication system using **static OTP** mode. Firebase SMS testing will be done in a later phase.

### Testing Approach
- ✅ Static OTP validation (no Firebase required)
- ✅ All endpoints tested with real API calls
- ✅ Success and error scenarios covered
- ✅ Request/Response examples provided
- ✅ Security features verified

---

## 🚀 Prerequisites

### 1. Start the Application Server

**Open Terminal/PowerShell and run:**
```bash
cd E:\New-Laravel-Project
php artisan serve --host=0.0.0.0 --port=8000
```

**Expected Output:**
```
Xdebug: [Step Debug] Time-out connecting to debugging client...
INFO  Server running on [http://0.0.0.0:8000].
```

### 2. Verify Database Connection

```bash
php artisan migrate:status
```

**Should show:** All migrations completed (6/6)

### 3. Check OTP Log File (For Debugging)

```bash
# View OTP log
E:\New-Laravel-Project\storage\logs\otp.log
```

---

## 📝 API Endpoints Reference

| # | Method | Endpoint | Auth | Purpose |
|---|--------|----------|------|---------|
| 1 | POST | /api/auth/login | ❌ No | Generate OTP |
| 2 | POST | /api/auth/verify-otp | ❌ No | Verify OTP & Get Token |
| 3 | POST | /api/auth/resend-otp | ❌ No | Resend OTP |
| 4 | POST | /api/auth/logout | ✅ Yes | Logout & Revoke Token |

---

## ✅ Step 1: Server Connection Test

### Purpose
Verify the API server is running and accessible

### Test Command
```powershell
Invoke-RestMethod -Uri "http://localhost:8000/up" -Method GET
```

### Expected Response (200 OK)
```
{"status":"ok"}
```

### Success Indicators
- ✅ Response status is 200
- ✅ Message confirms server is up
- ✅ No connection errors

---

## ✅ Step 2: Login Endpoint - Generate OTP

### Purpose
Generate and send OTP to user's phone number (static mode)

### Endpoint Details
```
POST /api/auth/login
Content-Type: application/json
```

### Request Body
```json
{
  "phone": "9876543210",
  "pin": "1234"
}
```

### Test Case 2.1: Valid Phone Number

**PowerShell Command:**
```powershell
$body = @{
    phone = "9876543210"
    pin = "1234"
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/login" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body

$response | ConvertTo-Json
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "data": {
    "phone": "9876543210",
    "expires_in": 600
  }
}
```

**What Happens:**
1. ✅ Backend generates random 6-digit OTP
2. ✅ OTP stored in database with 10-min expiry
3. ✅ OTP logged to `storage/logs/otp.log`
4. ✅ Response confirms OTP with 600-second (10-min) timeout

### Test Case 2.2: Missing Phone Field (Error)

**PowerShell Command:**
```powershell
$body = @{
    pin = "1234"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/login" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message
}
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "phone": ["The phone field is required."]
  }
}
```

### Getting the Generated OTP
The OTP is automatically logged to the file. Check it:

```bash
# View the OTP log file
Get-Content E:\New-Laravel-Project\storage\logs\otp.log -Tail 5
```

**Example Output:**
```
[2026-02-25 10:30:45] 📱 OTP for +919876543210: 456789
```

The OTP is: **456789**

---

## ✅ Step 3: Verify OTP Endpoint - Validate & Get Token

### Purpose
Verify the OTP and generate API token for authentication

### Endpoint Details
```
POST /api/auth/verify-otp
Content-Type: application/json
```

### Request Body
```json
{
  "phone": "9876543210",
  "otp": "456789"
}
```

### Test Case 3.1: Valid OTP Verification

**PowerShell Command:**
```powershell
# First, get the latest OTP from log
$logFile = "E:\New-Laravel-Project\storage\logs\otp.log"
$lastLine = Get-Content $logFile -Tail 1
if ($lastLine -match "OTP for.*: (\d{6})") {
    $otp = $matches[1]
}

Write-Host "Using OTP: $otp"

$body = @{
    phone = "9876543210"
    otp = $otp
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/verify-otp" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body

# Display response
@{
    success = $response.success
    message = $response.message
    user = $response.data.user
    token = $response.data.token
    token_type = $response.data.token_type
} | ConvertTo-Json
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "User",
      "phone": "9876543210",
      "email": null
    },
    "token": "pronto_91jsFd0XbvkGCupPvbJTGVdWZYfksvvFlrDfLVY6GnhYydJHKa1F2JNwzRv9",
    "token_type": "Bearer"
  }
}
```

**What Happens:**
1. ✅ Backend verifies OTP matches stored value
2. ✅ Checks OTP hasn't expired (10 minutes)
3. ✅ Generates random API token
4. ✅ Stores token in database
5. ✅ Returns user info + token
6. ✅ OTP cleared from database (security)

**Save the Token for Next Tests:**
```powershell
$token = $response.data.token
Write-Host "Your API Token: $token"
```

### Test Case 3.2: Invalid OTP (Error)

**PowerShell Command:**
```powershell
$body = @{
    phone = "9876543210"
    otp = "000000"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/verify-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Invalid OTP"
}
```

### Test Case 3.3: Expired OTP (Error)

Wait more than 10 minutes, then try to verify:

**Expected Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "OTP has expired"
}
```

### Test Case 3.4: Missing OTP Field (Error)

**PowerShell Command:**
```powershell
$body = @{
    phone = "9876543210"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/verify-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "otp": ["The otp field is required."]
  }
}
```

---

## ✅ Step 4: Resend OTP Endpoint

### Purpose
Resend OTP to user (e.g., if first one expired or not received)

### Endpoint Details
```
POST /api/auth/resend-otp
Content-Type: application/json
```

### Request Body
```json
{
  "phone": "9876543210"
}
```

### Test Case 4.1: Valid Resend Request

**PowerShell Command:**
```powershell
$body = @{
    phone = "9876543210"
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/resend-otp" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body

$response | ConvertTo-Json
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP resent successfully",
  "data": {
    "phone": "9876543210",
    "expires_in": 600
  }
}
```

**What Happens:**
1. ✅ Find user by phone number
2. ✅ Generate new 6-digit OTP
3. ✅ Replace previous OTP
4. ✅ Log new OTP
5. ✅ Return success message

### Test Case 4.2: Non-existent Phone (Error)

**PowerShell Command:**
```powershell
$body = @{
    phone = "5555555555"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/resend-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (404 Not Found):**
```json
{
  "success": false,
  "message": "User not found"
}
```

---

## ✅ Step 5: Logout Endpoint - Revoke Token

### Purpose
Logout user and revoke their API token

### Endpoint Details
```
POST /api/auth/logout
Authorization: Bearer <token>
Content-Type: application/json
```

### Test Case 5.1: Valid Logout with Valid Token

**PowerShell Command:**
```powershell
$token = "pronto_91jsFd0XbvkGCupPvbJTGVdWZYfksvvFlrDfLVY6GnhYydJHKa1F2JNwzRv9"

$headers = @{
    "Authorization" = "Bearer $token"
    "Content-Type" = "application/json"
}

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/logout" `
    -Method POST `
    -Headers $headers `
    -ContentType "application/json"

$response | ConvertTo-Json
```

**Expected Response (200 OK):**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

**What Happens:**
1. ✅ Extract token from Authorization header
2. ✅ Verify token is valid
3. ✅ Find user by token
4. ✅ Clear token from database
5. ✅ Return success message

### Test Case 5.2: Missing Authorization Header (Error)

**PowerShell Command:**
```powershell
$headers = @{
    "Content-Type" = "application/json"
}

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/logout" `
        -Method POST `
        -Headers $headers `
        -ContentType "application/json"
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Unauthorized - no token provided"
}
```

### Test Case 5.3: Invalid Token (Error)

**PowerShell Command:**
```powershell
$token = "pronto_invalid_token_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"

$headers = @{
    "Authorization" = "Bearer $token"
    "Content-Type" = "application/json"
}

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/logout" `
        -Method POST `
        -Headers $headers `
        -ContentType "application/json"
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Unauthorized - invalid token"
}
```

### Test Case 5.4: Reuse Revoked Token (Error)

**Scenario:** After logout, try to use same token again

**PowerShell Command:**
```powershell
# Assume token was already revoked from Step 5.1

$token = "pronto_91jsFd0XbvkGCupPvbJTGVdWZYfksvvFlrDfLVY6GnhYydJHKa1F2JNwzRv9"

$headers = @{
    "Authorization" = "Bearer $token"
    "Content-Type" = "application/json"
}

try {
    $response = Invoke-RestMethod -Uri "http://localhost:8000/api/auth/logout" `
        -Method POST `
        -Headers $headers `
        -ContentType "application/json"
} catch {
    $_.Exception.Response.StatusCode.Value__
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
```

**Expected Response (401 Unauthorized):**
```json
{
  "success": false,
  "message": "Unauthorized - invalid token"
}
```

---

## 🔐 Security Features Verified

### ✅ Feature 1: Phone Number Validation
- Accepts 10-digit and +91XXXXXXXXXX formats
- Normalizes to standard 10-digit format
- Prevents duplicate entries

### ✅ Feature 2: OTP Security
- 6-digit random numbers (100,000 to 999,999)
- 10-minute expiration
- Auto-cleared after successful verification
- Cannot reuse expired OTP

### ✅ Feature 3: Token Security
- 60-character random tokens with `pronto_` prefix
- Bearer token format (RFC 6750 compliant)
- Stored in database with user
- Revoked on logout
- Cannot be reused after revocation
- Unique per user (one active token per user)

### ✅ Feature 4: Request Validation
- Required field validation (phone, otp, pin)
- Returns 422 for missing fields
- Returns 401 for auth failures
- Returns 404 for non-existent users

### ✅ Feature 5: Error Handling
- Proper HTTP status codes
- Clear error messages
- No sensitive information in errors
- Consistent response format

---

## 📊 Complete Testing Flow

### Flow 1: Successful Authentication
```
1. POST /api/auth/login
   ↓ (200) OTP generated
2. Read OTP from log file
   ↓ (OTP retrieved)
3. POST /api/auth/verify-otp
   ↓ (200) Token generated
4. Store token for protected endpoints
   ↓ (token saved)
✅ Authentication Complete
```

### Flow 2: Error Handling
```
1. POST /api/auth/login (with invalid data)
   ↓ (422) Validation error
2. POST /api/auth/verify-otp (with wrong OTP)
   ↓ (401) Unauthorized
3. POST /api/auth/logout (without token)
   ↓ (401) Unauthorized
✅ Error Handling Verified
```

### Flow 3: Token Lifecycle
```
1. Generate token via verify-otp
   ↓ (token created)
2. Use token for protected endpoints
   ↓ (401 without token)
3. Logout and revoke token
   ↓ (token deleted)
4. Attempt reuse revoked token
   ↓ (401) Token invalid
✅ Token Lifecycle Complete
```

---

## 🚦 Automated Testing Script

Run the comprehensive test script:

```powershell
# In PowerShell, run:
E:\New-Laravel-Project\test-authentication-api.ps1
```

This script will:
- ✅ Test all endpoints
- ✅ Verify success scenarios
- ✅ Test error cases
- ✅ Check response formats
- ✅ Validate HTTP status codes
- ✅ Generate test report

---

## 📋 Manual Testing Checklist

Use this checklist to verify each endpoint:

### Endpoint 1: POST /api/auth/login
- [ ] Valid phone returns 200 with OTP message
- [ ] Missing phone returns 422 error
- [ ] OTP logged to file
- [ ] Expires_in shows 600 seconds

### Endpoint 2: POST /api/auth/verify-otp
- [ ] Valid OTP returns 200 with token
- [ ] Invalid OTP returns 401 error
- [ ] Expired OTP returns 401 error
- [ ] Missing OTP returns 422 error
- [ ] Response includes user info and token

### Endpoint 3: POST /api/auth/resend-otp
- [ ] Valid phone returns 200 with success
- [ ] New OTP generated and logged
- [ ] Non-existent phone returns 404 error
- [ ] Expires_in shows 600 seconds

### Endpoint 4: POST /api/auth/logout
- [ ] Valid token returns 200 with success
- [ ] Missing authorization returns 401 error
- [ ] Invalid token returns 401 error
- [ ] Revoked token cannot be reused (401)

---

## 🔧 Troubleshooting

### Issue: "Cannot connect to server"
**Solution:** Start the server first
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

### Issue: "OTP not found in log file"
**Solution:** Check if OTP was just logged
```bash
Get-Content E:\New-Laravel-Project\storage\logs\otp.log -Tail 3
```

### Issue: "Invalid OTP error immediately"
**Solution:** OTP may have expired (10 minutes). Request new one:
```bash
POST /api/auth/resend-otp
```

### Issue: "Token rejected on logout"
**Solution:** Token may be invalid or already revoked. Generate new token:
```bash
POST /api/auth/verify-otp (with valid OTP)
```

---

## ✅ Success Criteria

All tests are **successful** when:

- ✅ All 4 endpoints responding correctly
- ✅ Valid requests return 200 OK
- ✅ Invalid requests return appropriate error codes
- ✅ OTP generates and logs correctly
- ✅ Tokens generate and work for protected routes
- ✅ Tokens revoke on logout
- ✅ All error messages are clear
- ✅ All response formats are consistent

---

## 📅 Next Phase: Firebase Real SMS

**When to move to Firebase SMS testing:**

1. ✅ All static OTP tests pass (this phase)
2. ✅ Ready to use real phone numbers
3. ✅ Firebase credentials obtained
4. ✅ Team available for testing

**Firebase Testing Will Include:**
- Real SMS delivery verification
- Actual phone number testing
- SMS timeout testing
- Multiple user testing
- SMS retry logic verification

**See:** [FIREBASE_OTP_SETUP.md](../FIREBASE_OTP_SETUP.md) for Firebase configuration

---

## 📞 Support

For questions or issues:
1. Check this guide's Troubleshooting section
2. Review log files in `storage/logs/`
3. Check API response messages
4. Ask team lead if stuck

---

**Document Version:** 1.0  
**Last Updated:** 2026-02-25  
**Status:** ✅ Ready for Testing
