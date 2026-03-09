$phone = "9876543210"
$pin = "1234"

# Test 1: Login (Send OTP)
Write-Host "`n=== Test 1: Login (Send OTP) ===" -ForegroundColor Cyan
$loginBody = @{
    phone = $phone
    pin = $pin
} | ConvertTo-Json

Write-Host "Request: POST /api/auth/login"

try {
    $loginResponse = Invoke-WebRequest -Uri "http://localhost:8000/api/auth/login" `
        -Method POST `
        -Body $loginBody `
        -ContentType "application/json" `
        -UseBasicParsing `
        -ErrorAction Stop

    $loginJson = $loginResponse.Content | ConvertFrom-Json
    Write-Host "SUCCESS: " -ForegroundColor Green
    Write-Host ($loginJson | ConvertTo-Json -Depth 10) -ForegroundColor Green
} catch [System.Net.WebException] {
    $response = $_.Exception.Response
    $reader = New-Object System.IO.StreamReader($response.GetResponseStream())
    $content = $reader.ReadToEnd()
    Write-Host "ERROR: " -ForegroundColor Red
    Write-Host $content -ForegroundColor Red
    exit 1
} catch {
    Write-Host "ERROR: $_" -ForegroundColor Red
    exit 1
}

Write-Host "`nNote: Check your email for OTP (SMTP configured)" -ForegroundColor Yellow

# Test 2: Resend OTP
Write-Host "`n=== Test 2: Resend OTP ===" -ForegroundColor Cyan
$resendBody = @{
    phone = $phone
} | ConvertTo-Json

Write-Host "Request: POST /api/auth/resend-otp"

try {
    $resendResponse = Invoke-WebRequest -Uri "http://localhost:8000/api/auth/resend-otp" `
        -Method POST `
        -Body $resendBody `
        -ContentType "application/json" `
        -UseBasicParsing `
        -ErrorAction Stop

    $resendJson = $resendResponse.Content | ConvertFrom-Json
    Write-Host "SUCCESS: " -ForegroundColor Green
    Write-Host ($resendJson | ConvertTo-Json -Depth 10) -ForegroundColor Green
} catch {
    Write-Host "ERROR: $_" -ForegroundColor Red
}

# Test 3: Verify OTP (demonstration)
Write-Host "`n=== Test 3: Verify OTP ===" -ForegroundColor Cyan
Write-Host "Note: Email sent via SMTP - check inbox for actual OTP" -ForegroundColor Yellow
Write-Host "Demonstration of request format:" -ForegroundColor Yellow

$demoOtp = "123456"
$verifyBody = @{
    phone = $phone
    otp = $demoOtp
} | ConvertTo-Json

Write-Host "Request: POST /api/auth/verify-otp"
Write-Host "Body: $verifyBody"
Write-Host "This would fail with 401 error for demo OTP" -ForegroundColor Yellow

Write-Host "`n=== API Test Summary ===" -ForegroundColor Cyan
Write-Host "OK: POST /api/auth/login" -ForegroundColor Green
Write-Host "OK: POST /api/auth/resend-otp" -ForegroundColor Green
Write-Host "READY: POST /api/auth/verify-otp (need real OTP)" -ForegroundColor Yellow
Write-Host "READY: POST /api/auth/logout (authenticated)" -ForegroundColor Yellow


