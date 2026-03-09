#!/usr/bin/env pwsh
# User Profile API Testing Script

$BASE_URL = "http://localhost:8000"
$API_URL = "$BASE_URL/api"

Write-Host ""
Write-Host "USER PROFILE API TESTING" -ForegroundColor Cyan
Write-Host "=======================" -ForegroundColor Cyan
Write-Host ""

# Step 1: Login
Write-Host "STEP 1: Login to get token" -ForegroundColor Yellow
$phone = "9876543210"
$pin = "1234"

$body = @{phone=$phone; pin=$pin} | ConvertTo-Json
$loginResponse = Invoke-RestMethod -Uri "$API_URL/auth/login" -Method POST `
  -ContentType "application/json" -Body $body

Write-Host "Login successful" -ForegroundColor Green
$script:testPhone = $phone

# Step 2: Get OTP from log
Write-Host ""
Write-Host "STEP 2: Get OTP from log" -ForegroundColor Yellow

$OTP_LOG_FILE = "e:\New-Laravel-Project\storage\logs\otp.log"
$lastLine = Get-Content $OTP_LOG_FILE -Tail 1
if ($lastLine -match "OTP for.*: (\d{6})") {
    $otp = $matches[1]
    Write-Host "OTP: $otp" -ForegroundColor Green
    $script:actualOTP = $otp
}

# Step 3: Verify OTP to get token
Write-Host ""
Write-Host "STEP 3: Verify OTP and get token" -ForegroundColor Yellow

$body = @{phone=$script:testPhone; otp=$script:actualOTP} | ConvertTo-Json
$verifyResponse = Invoke-RestMethod -Uri "$API_URL/auth/verify-otp" -Method POST `
  -ContentType "application/json" -Body $body

if ($verifyResponse.success) {
    $script:authToken = $verifyResponse.data.token
    Write-Host "Token obtained" -ForegroundColor Green
    Write-Host "Token: $($script:authToken.Substring(0,30))..." -ForegroundColor Gray
}

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "Testing User Profile Endpoints" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Test 1: Get Profile
Write-Host "TEST 1: GET /api/user/profile" -ForegroundColor Yellow
Write-Host "---" -ForegroundColor Gray

$headers = @{"Authorization"="Bearer $($script:authToken)"}
$response = Invoke-RestMethod -Uri "$API_URL/user/profile" -Method GET -Headers $headers

if ($response.success) {
    Write-Host "[PASS] Get profile successful" -ForegroundColor Green
    Write-Host "User: $($response.data.name)" -ForegroundColor Gray
    Write-Host "Phone: $($response.data.phone)" -ForegroundColor Gray
    Write-Host "Email: $($response.data.email)" -ForegroundColor Gray
} else {
    Write-Host "[FAIL] Get profile failed" -ForegroundColor Red
}

Write-Host ""

# Test 2: Update Profile
Write-Host "TEST 2: PUT /api/user/profile" -ForegroundColor Yellow
Write-Host "---" -ForegroundColor Gray

$body = @{
    name="Divya Sethi"
    email="divya@pronto.com"
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "$API_URL/user/profile" -Method PUT `
  -ContentType "application/json" -Headers $headers -Body $body

if ($response.success) {
    Write-Host "[PASS] Profile updated" -ForegroundColor Green
    Write-Host "Updated name: $($response.data.name)" -ForegroundColor Gray
    Write-Host "Updated email: $($response.data.email)" -ForegroundColor Gray
} else {
    Write-Host "[FAIL] Profile update failed" -ForegroundColor Red
}

Write-Host ""

# Test 3: Upload Profile Photo
Write-Host "TEST 3: POST /api/user/profile/photo" -ForegroundColor Yellow
Write-Host "---" -ForegroundColor Gray

# Note: For photo upload in Postman, use form-data with key 'photo' and select file
Write-Host "[INFO] Photo upload test - use Postman for file upload" -ForegroundColor Yellow
Write-Host "[INFO] Method: POST" -ForegroundColor Gray
Write-Host "[INFO] URL: $API_URL/user/profile/photo" -ForegroundColor Gray
Write-Host "[INFO] Headers: Authorization: Bearer token" -ForegroundColor Gray
Write-Host "[INFO] Body: form-data with key 'photo' (select image file)" -ForegroundColor Gray

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "All tests completed!" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
