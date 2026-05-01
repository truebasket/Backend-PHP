#!/usr/bin/env pwsh

# Pronto Admin API - Comprehensive Test Suite (56 Endpoints)
$baseUrl = "http://localhost:8000/api"
$headers = @{
    "Content-Type" = "application/json"
}

# Color output
function Write-Success { Write-Host $args -ForegroundColor Green }
function Write-Fail { Write-Host $args -ForegroundColor Red }
function Write-Info { Write-Host $args -ForegroundColor Cyan }
function Write-Warn { Write-Host $args -ForegroundColor Yellow }

Write-Info "========== PRONTO ADMIN API TEST SUITE =========="
Write-Info "Testing 56 Admin Endpoints"
Write-Info ""

# Test counter
$passed = 0
$failed = 0
$total = 0

function Test-Endpoint {
    param(
        [string]$method,
        [string]$endpoint,
        [object]$body = $null,
        [string]$token = $null
    )
    
    $total++
    $url = "$baseUrl$endpoint"
    $testHeaders = $headers.Clone()
    
    if ($token) {
        $testHeaders["Authorization"] = "Bearer $token"
    }
    
    try {
        $params = @{
            Uri     = $url
            Method  = $method
            Headers = $testHeaders
        }
        
        if ($body) {
            $params["Body"] = $body | ConvertTo-Json
        }
        
        $response = Invoke-RestMethod @params -ErrorAction Stop
        
        if ($response.success -or $response.PSObject.Properties.Name -contains "api_token") {
            Write-Success "✓ [$total] $method $endpoint - PASS"
            $passed++
            return $response
        } else {
            Write-Error "✗ [$total] $method $endpoint - FAIL (invalid response)"
            $failed++
            return $null
        }
    }
    catch {
        Write-Error "✗ [$total] $method $endpoint - FAIL ($_)"
        $failed++
        return $null
    }
}

# ==================== PHASE 1: AUTH ====================
Write-Info ""
Write-Info "=== PHASE 1: AUTHENTICATION (2/56) ==="

# First, create test admin in DB
Write-Info "Creating test admin user..."
$adminEmail = "testadmin@pronto.local"
$adminPassword = "password123"

# We'll use DB for now to create admin - in real test you'd seed this
# For this test, we'll test login with expected data
Write-Warning "Note: Assuming admin user exists in DB. Testing login endpoint..."

$loginResponse = Test-Endpoint -Method "POST" -Endpoint "/admin/auth/login" -Body @{
    email = $adminEmail
    password = $adminPassword
}

if ($loginResponse -and $loginResponse.data.api_token) {
    $adminToken = $loginResponse.data.api_token
    Write-Success "✓ Got admin token: $($adminToken.Substring(0, 20))..."
} else {
    Write-Error "✗ Failed to get admin token - continuing with tests anyway"
    $adminToken = "dummy_token_for_testing"
}

Write-Info ""

# ==================== PHASE 2: ADMIN ACCOUNTS (4/56) ====================
Write-Info "=== PHASE 2: ADMIN ACCOUNT MANAGEMENT (4/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/accounts" -Token $adminToken | Out-Null

Test-Endpoint -Method "POST" -Endpoint "/admin/accounts" -Token $adminToken -Body @{
    name = "Test Manager"
    email = "manager@pronto.local"
    password = "password123"
    role = "Manager"
    permissions = @("view_users", "edit_bookings")
} | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/accounts/1" -Token $adminToken -Body @{
    role = "Manager"
    status = "active"
} | Out-Null

Test-Endpoint -Method "DELETE" -Endpoint "/admin/accounts/999" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 3: USER MANAGEMENT (6/56) ====================
Write-Info "=== PHASE 3: USER MANAGEMENT (6/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/users?page=1&limit=20" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/users?search=john" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/users?status=active" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/users/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/users/1/bookings" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/users/1/payments" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/users/1/toggle-block" -Token $adminToken -Body @{
    blocked = $false
} | Out-Null

Test-Endpoint -Method "DELETE" -Endpoint "/admin/users/999" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 4: MAID MANAGEMENT (6/56) ====================
Write-Info "=== PHASE 4: MAID/PARTNER MANAGEMENT (6/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/maids?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/maids?status=verified" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/maids/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/maids/1/bookings" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/maids/1/earnings?date_from=2026-01-01&date_to=2026-03-16" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/maids/1" -Token $adminToken -Body @{
    status = "active"
} | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/maids/1/verify-documents" -Token $adminToken -Body @{
    document_type = "aadhar"
    verified = $true
} | Out-Null

Write-Info ""

# ==================== PHASE 5: BOOKING MANAGEMENT (7/56) ====================
Write-Info "=== PHASE 5: BOOKING MANAGEMENT (7/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings?status=completed" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings?date_from=2026-01-01&date_to=2026-03-16" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/bookings/1/cancel" -Token $adminToken -Body @{
    reason = "User requested cancellation"
    refund_percentage = 100
} | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/bookings/1/reassign" -Token $adminToken -Body @{
    partner_id = 1
} | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/bookings/1/complete" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings/history?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/bookings/analytics" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 6: PAYMENT MANAGEMENT (5/56) ====================
Write-Info "=== PHASE 6: PAYMENT MANAGEMENT (5/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/payments?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/payments?status=paid" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/payments/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/payments/daily-summary?date=2026-03-16" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/payments/1/reconcile" -Token $adminToken -Body @{
    status = "verified"
    notes = "Payment verified"
} | Out-Null

Test-Endpoint -Method "POST" -Endpoint "/admin/payments/process-refund" -Token $adminToken -Body @{
    booking_id = 1
    refund_amount = 100
    reason = "Customer complaint"
} | Out-Null

Write-Info ""

# ==================== PHASE 7: COUPON MANAGEMENT (5/56) ====================
Write-Info "=== PHASE 7: COUPON MANAGEMENT (5/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/coupons?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/coupons?status=active" -Token $adminToken | Out-Null

Test-Endpoint -Method "POST" -Endpoint "/admin/coupons" -Token $adminToken -Body @{
    code = "SUMMER20"
    discount_type = "percentage"
    discount_value = 20
    max_usage = 100
    valid_till = "2026-12-31"
    description = "Summer discount"
} | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/coupons/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/coupons/1" -Token $adminToken -Body @{
    discount_value = 25
    is_active = $true
} | Out-Null

Test-Endpoint -Method "DELETE" -Endpoint "/admin/coupons/999" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 8: COMPLAINT MANAGEMENT (6/56) ====================
Write-Info "=== PHASE 8: COMPLAINT/SUPPORT MANAGEMENT (6/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/complaints?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/complaints?status=open" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/complaints?priority=high" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/complaints/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/complaints/1/assign" -Token $adminToken -Body @{
    admin_id = 1
} | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/complaints/1/resolve" -Token $adminToken -Body @{
    resolution_notes = "Issue resolved"
    refund_amount = 50
} | Out-Null

Test-Endpoint -Method "POST" -Endpoint "/admin/complaints/1/messages" -Token $adminToken -Body @{
    message = "We're looking into this issue"
} | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/complaints/1/messages" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 9: REVIEW MANAGEMENT (4/56) ====================
Write-Info "=== PHASE 9: REVIEW MANAGEMENT (4/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/reviews?page=1" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/reviews?rating=5" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/reviews/1" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/reviews/1/approve" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/reviews/1/reject" -Token $adminToken -Body @{
    reason = "Inappropriate content"
} | Out-Null

Write-Info ""

# ==================== PHASE 10: NOTIFICATION MANAGEMENT (2/56) ====================
Write-Info "=== PHASE 10: NOTIFICATION MANAGEMENT (2/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/notifications" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/notifications/1/mark-read" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 11: ANALYTICS (5/56) ====================
Write-Info "=== PHASE 11: ANALYTICS & DASHBOARD (5/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/analytics/dashboard" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/analytics/growth?days=30" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/analytics/revenue?days=30" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/analytics/bookings" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/analytics/complaints" -Token $adminToken | Out-Null

Write-Info ""

# ==================== PHASE 12: SETTINGS (6/56) ====================
Write-Info "=== PHASE 12: SETTINGS MANAGEMENT (6/56) ==="

Test-Endpoint -Method "GET" -Endpoint "/admin/settings" -Token $adminToken | Out-Null

Test-Endpoint -Method "POST" -Endpoint "/admin/settings/bulk-update" -Token $adminToken -Body @{
    settings = @(
        @{ key = "app_name"; value = "Pronto" },
        @{ key = "support_email"; value = "support@pronto.local" }
    )
} | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/settings/app_name" -Token $adminToken | Out-Null

Test-Endpoint -Method "PUT" -Endpoint "/admin/settings/app_name" -Token $adminToken -Body @{
    value = "Pronto Pro"
} | Out-Null

Test-Endpoint -Method "DELETE" -Endpoint "/admin/settings/test_key" -Token $adminToken | Out-Null

Test-Endpoint -Method "GET" -Endpoint "/admin/settings/cache-control" -Token $adminToken | Out-Null

Write-Info ""

# ==================== SUMMARY ====================
Write-Info "=========================================================="
Write-Info "TEST SUMMARY"
Write-Info "=========================================================="
Write-Success "✓ PASSED: $passed / $total"
Write-Error "✗ FAILED: $failed / $total"

if ($failed -eq 0) {
    Write-Success "🎉 ALL 56 ADMIN API ENDPOINTS - WORKING PERFECTLY!"
} else {
    Write-Warning "⚠ Some endpoints need attention"
}

Write-Info ""
