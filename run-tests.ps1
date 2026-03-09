$B = "http://127.0.0.1:8000"; $R = @()
function T($n,$m,$u,$bd=$null,$tk=$null) {
    $h = @{"Accept"="application/json";"Content-Type"="application/json"}
    if($tk){$h["Authorization"]="Bearer $tk"}
    $p = @{Uri="$B$u";Method=$m;Headers=$h;ErrorAction="Stop"}
    if($bd){$p["Body"]=($bd|ConvertTo-Json -Depth 10 -Compress)}
    try { $x=Invoke-RestMethod @p; $script:R+="PASS  $n"; return $x }
    catch { 
        $c=$_.Exception.Response.StatusCode.value__
        try{$msg=($_.ErrorDetails.Message|ConvertFrom-Json).message}catch{$msg="(no msg)"}
        $script:R+="FAIL  $n  [$c] $msg"; return $null 
    }
}

# 1. Auth
T "1.1 Login" POST "/api/auth/login" @{phone="9876543210";phone_code="+91"} | Out-Null
$otpLines = php get-otp.php 2>&1
$otp = ($otpLines | Select-String -Pattern '^\d{4,8}$' | Select-Object -First 1).ToString().Trim()
Write-Host "OTP=$otp"
$v=T "1.2 VerifyOTP" POST "/api/auth/verify-otp" @{phone="9876543210";phone_code="+91";otp=$otp}
$TK=if($v){$v.data.token}else{""}
Write-Host "TOKEN=$TK"
T "1.3 ResendOTP" POST "/api/auth/resend-otp" @{phone="9876543210";phone_code="+91"} | Out-Null

# 2. Location
T "2.1 SearchLoc"   GET "/api/location/search?q=Delhi" | Out-Null
T "2.2 ByCoords"    GET "/api/location/by-coordinates?latitude=28.6139&longitude=77.2090" | Out-Null
T "2.3 CheckArea"   POST "/api/location/check-service-area" @{latitude=28.6139;longitude=77.2090} | Out-Null
T "2.4 ServiceAreas" GET "/api/location/service-areas" | Out-Null

# 3. Profile
T "3.1 GetProfile"    GET "/api/user/profile" -tk $TK | Out-Null
T "3.2 UpdateProfile" PUT "/api/user/profile" @{name="Ravi Kumar";email="ravi@test.com"} $TK | Out-Null

# 4. Addresses
$aR=T "4.2 AddAddress" POST "/api/user/addresses" @{label="Home";address_line1="201 Ganpati";city="Delhi";state="Delhi";pincode="110086";latitude=28.7183;longitude=77.1025;is_default=$true} $TK
$AID=if($aR -and $aR.data){$aR.data.id}else{1}
T "4.1 ListAddresses" GET "/api/user/addresses" -tk $TK | Out-Null
T "4.3 GetAddress"    GET "/api/user/addresses/$AID" -tk $TK | Out-Null
T "4.4 UpdateAddress" PUT "/api/user/addresses/$AID" @{label="Home";address_line1="203 Ganpati";city="Delhi";state="Delhi";pincode="110086"} $TK | Out-Null

# 5. Members
$mR=T "5.2 AddMember" POST "/api/user/members" @{name="Priya Sharma";phone="9123456789";phone_code="+91";relationship="spouse"} $TK
$MID=if($mR -and $mR.data){$mR.data.id}else{1}
T "5.1 ListMembers" GET "/api/user/members" -tk $TK | Out-Null
T "5.3 GetMember"   GET "/api/user/members/$MID" -tk $TK | Out-Null
T "5.4 UpdateMember" PUT "/api/user/members/$MID" @{name="Priya Kumar";phone="9123456789";phone_code="+91";relationship="spouse"} $TK | Out-Null

# 6. Services
$sR=T "6.1 ListServices" GET "/api/services" -tk $TK
$SID=if($sR -and $sR.data -and $sR.data.Count -gt 0){$sR.data[0].id}else{1}
T "6.2 GetService" GET "/api/services/$SID" -tk $TK | Out-Null
T "6.3 Durations"  GET "/api/services/$SID/durations" -tk $TK | Out-Null

# 7. Cart
$cR=T "7.2 AddCart" POST "/api/cart/add" @{service_id=$SID;quantity=1} $TK
$CID=if($cR -and $cR.data){$cR.data.id}else{1}
T "7.1 ViewCart"  GET "/api/cart" -tk $TK | Out-Null
T "7.3 UpdateCart" PUT "/api/cart/$CID" @{quantity=2} $TK | Out-Null
T "7.4 ClearCart"  POST "/api/cart/clear" @{} $TK | Out-Null

# 8. Coupons
T "8.1 ListCoupons"    GET "/api/coupons" -tk $TK | Out-Null
T "8.2 ValidateCoupon" POST "/api/coupons/validate" @{code="SPRING25";order_amount=300} $TK | Out-Null

# 9. Slots
T "9.1 AvailSlots" GET "/api/bookings/available-slots?date=2026-03-15&service_id=$SID" -tk $TK | Out-Null
T "9.2 AvailDates" GET "/api/bookings/available-dates?month=2026-03&service_id=$SID" -tk $TK | Out-Null

# 10. Create Bookings
$bR=T "10.1 InstantBook" POST "/api/bookings/instant" @{address_id=$AID;services=@(@{service_id=$SID;quantity=1});subtotal=450;gst=81;total=531} $TK
$BID=if($bR -and $bR.data){$bR.data.id}else{1}
T "10.2 ScheduledBook" POST "/api/bookings/scheduled" @{address_id=$AID;services=@(@{service_id=$SID;quantity=1});scheduled_date="2026-03-15";time_slot="7:30 PM";subtotal=450;gst=81;total=531} $TK | Out-Null
T "10.3 RecurringBook" POST "/api/bookings/recurring" @{address_id=$AID;services=@(@{service_id=$SID;quantity=1});selected_days=@("Monday","Wednesday");start_date="2026-03-15";end_date="2026-04-15";time_slot="9:00 AM";duration="2 hr";total_visits=10;subtotal_per_visit=450;gst_per_visit=81;total_per_visit=531;grand_total=5310} $TK | Out-Null

# 11. Booking Flow
T "11.1 FindPartner"  POST "/api/bookings/$BID/find-partner" @{} $TK | Out-Null
T "11.2 BookingStatus" GET "/api/bookings/$BID/status" -tk $TK | Out-Null
T "11.3 TrackPartner" GET "/api/bookings/$BID/track" -tk $TK | Out-Null
T "11.4 AddTip"        POST "/api/bookings/$BID/tip" @{tip_amount=20} $TK | Out-Null

# 12. Payment - create a fresh booking for cash pay test
$cbR=T "CashBook" POST "/api/bookings/instant" @{address_id=$AID;services=@(@{service_id=$SID;quantity=1});subtotal=450;gst=81;total=531} $TK
$CBID=if($cbR -and $cbR.data){$cbR.data.id}else{$BID}
# Force CBID to 'in_progress' so Razorpay createOrder validation passes (Razorpay itself will fail with 500 since keys are test placeholders)
php force-booking-status.php $CBID in_progress 2>&1 | Out-Null
T "12.1 CreateRazorpayOrder" POST "/api/bookings/$CBID/payment/create-order" @{tip_amount=20} $TK | Out-Null
# Reset CBID back to pending so cashPayment can mark it completed
php force-booking-status.php $CBID pending 2>&1 | Out-Null
T "12.3 CashPayment" POST "/api/bookings/$CBID/payment/cash" @{tip_amount=10} $TK | Out-Null

# 13. My Bookings
T "13.1 AllBookings" GET "/api/bookings" -tk $TK | Out-Null
T "13.2 InstantFilter" GET "/api/bookings?booking_type=instant" -tk $TK | Out-Null
T "13.3 ScheduledFilter" GET "/api/bookings?booking_type=scheduled" -tk $TK | Out-Null
T "13.4 RecurringFilter" GET "/api/bookings?booking_type=recurring" -tk $TK | Out-Null
T "13.5 OngoingFilter"   GET "/api/bookings?status_group=ongoing" -tk $TK | Out-Null
T "13.6 CompletedFilter" GET "/api/bookings?status_group=completed" -tk $TK | Out-Null
T "13.7 GetBooking"      GET "/api/bookings/$BID" -tk $TK | Out-Null
T "13.8 BookAgain"       GET "/api/bookings/$BID/book-again" -tk $TK | Out-Null

# 14. Rating
T "14.1 RateInfo"     GET "/api/bookings/$CBID/rate-info" -tk $TK | Out-Null
T "14.2 SubmitRating" POST "/api/bookings/$CBID/rate" @{rating=5;review="Excellent!"} $TK | Out-Null

# Logout
T "1.4 Logout" POST "/api/auth/logout" @{} $TK | Out-Null

# Summary
Write-Host "`n========== RESULTS ==========" -ForegroundColor Cyan
$R | ForEach-Object { if($_ -like "PASS*"){Write-Host $_ -ForegroundColor Green}else{Write-Host $_ -ForegroundColor Red} }
$pp=($R|Where-Object{$_ -like "PASS*"}).Count
$ff=($R|Where-Object{$_ -like "FAIL*"}).Count
Write-Host "`nTotal: PASS=$pp  FAIL=$ff" -ForegroundColor Cyan
Write-Host "IDs: AID=$AID  SID=$SID  BID=$BID  CBID=$CBID" -ForegroundColor Yellow
