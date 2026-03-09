# API Analysis: Figma Screenshots vs Backend APIs

## 📊 COMPREHENSIVE ANALYSIS

Based on your Figma screenshots showing the complete booking flow, here's what APIs exist and what's missing:

---

## ✅ ALREADY CREATED APIs (14 Working)

### 1. **Services Management** (Working ✅)
```
GET /api/services                    ✅ Get all services (Screenshot 1)
GET /api/services/{id}               ✅ Get service details
```
**Figma Usage:** Browse "All house help services" grid

---

### 2. **Instant Booking** (Working ✅)
```
POST /api/bookings/instant           ✅ Create instant booking
```
**Figma Usage:** Screenshot 3-5 "Instant" tab → Review booking → Book Now

**Request Fields:**
- address_id, services[], subtotal, gst, total, coupon_code

---

### 3. **Scheduled Booking** (Working ✅)
```
POST /api/bookings/scheduled         ✅ Create scheduled booking
```
**Figma Usage:** Screenshot 6-9 "Scheduled" tab → Select date/time → Book Now

**Request Fields:**
- address_id, scheduled_date, time_slot, services[], subtotal, gst, total

---

### 4. **Recurring Booking** (Working ✅)
```
POST /api/bookings/recurring         ✅ Create recurring booking
PUT /api/bookings/recurring/{id}     ✅ Edit recurring booking
```
**Figma Usage:** Screenshot 10-13 "Recurring" tab → Select frequency → Select days → Select duration → Book Now

**Request Fields:**
- address_id, selected_days[], time_slot, start_date, end_date, duration, services[], total_visits

---

### 5. **Booking Management** (Partial ✅)
```
GET /api/bookings                    ✅ List user bookings
DELETE /api/bookings/{id}            ✅ Cancel booking
GET /api/bookings/{id}               ❌ GET SINGLE BOOKING - MISSING!
```

---

### 6. **Coupon System** (Working ✅)
```
GET /api/coupons                     ✅ List available coupons
POST /api/coupons/validate           ✅ Validate & apply coupon
```
**Figma Usage:** "View all coupons" button → Shows "₹90 saved on the total!"

---

### 7. **Address Management** (Working ✅)
```
GET /api/user/addresses              ✅ Get all addresses
POST /api/user/addresses             ✅ Add new address
GET /api/user/addresses/{id}         ✅ Get single address
PUT /api/user/addresses/{id}         ✅ Update address
DELETE /api/user/addresses/{id}      ✅ Delete address
```
**Figma Usage:** "Home" dropdown showing "233, Ganpali Nagar 25..."

---

## ❌ MISSING CRITICAL APIs (4 Required)

### 1. **CART MANAGEMENT** ⚠️ CRITICAL
**Figma Shows:** Screenshot 1 → Services with "+" button to add to cart

**Missing Endpoints:**
```
POST /api/cart/add                   ❌ Add service to cart
GET /api/cart                        ❌ Get cart items with quantity
PUT /api/cart/{item_id}              ❌ Update service quantity
DELETE /api/cart/{item_id}           ❌ Remove service from cart
POST /api/cart/clear                 ❌ Clear entire cart
```

**Why Needed:** 
- User adds multiple services to cart
- User can update quantity before booking
- User sees cart total before checkout

**Figma Evidence:** 
- Screenshot 1: Services grid with add buttons
- Screenshot 3: "Review booking 2 services" (from cart)

---

### 2. **AVAILABLE TIME SLOTS** ⚠️ CRITICAL
**Figma Shows:** Screenshots 6-7 showing time slot selection (2:30 PM options across dates)

**Missing Endpoint:**
```
GET /api/bookings/available-slots    ❌ Get available time slots
```

**Required Query Params:**
- `date` (required) - Date for which to fetch slots
- `service_ids` (optional) - Filter by services
- `duration` (optional) - For recurring bookings

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "date": "2026-02-09",
    "available_slots": [
      { "time": "2:30 PM", "available": true },
      { "time": "3:00 PM", "available": true },
      { "time": "3:30 PM", "available": false }
    ]
  }
}
```

**Why Needed:**
- Show available time slots for scheduled booking
- Show available time slots for recurring booking
- Prevent overbooking

**Figma Evidence:**
- Screenshots 6-7: Multiple time slots (2:30 PM, 3:00 PM, etc.)
- Screenshots 10-11: Time slot selection for recurring

---

### 3. **GET SINGLE BOOKING DETAILS** ⚠️ CRITICAL
**Figma Shows:** Screenshots 3-5, 8-9, 12-13 showing "Booking details" section

**Missing Endpoint:**
```
GET /api/bookings/{booking_id}       ❌ Get full booking details
```

**Why Needed:**
- Display booking confirmation after creation
- Show "Review booking" screen with:
  - Services list with quantities
  - Location details
  - Billing breakdown (Subtotal, GST, Total)
  - Coupon discount info

**Figma Evidence:**
- Screenshots show "Review booking", "Booking details", "Bill Details"
- Users need to see complete booking info after placing order

---

### 4. **SERVICE DURATIONS** ⚠️ IMPORTANT
**Figma Shows:** Screenshots 10-11 "Select Duration" with options: 0.5 hr (₹99), 1 hr (₹149), 1.5 hr (₹199)

**Missing Endpoint:**
```
GET /api/services/{service_id}/durations  ❌ Get duration options
```
OR modify existing:
```
GET /api/services/{service_id}            ✅ Enhance to include durations
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Utensils",
    "durations": [
      { "duration": "0.5 hr", "price": 99 },
      { "duration": "1 hr", "price": 149 },
      { "duration": "1.5 hr", "price": 199 }
    ]
  }
}
```

**Why Needed:**
- Show duration options for recurring bookings
- Calculate price based on selected duration
- Allow users to choose flexible time slots

---

## 📋 Summary Table

| Feature | API | Status | Figma Location |
|---------|-----|--------|-----------------|
| Browse Services | GET /api/services | ✅ Ready | Screenshot 1 |
| Service Details | GET /api/services/{id} | ✅ Ready | Screenshot 1 |
| Add to Cart | POST /api/cart/add | ❌ Missing | Screenshot 1 |
| View Cart | GET /api/cart | ❌ Missing | Screenshot 1-3 |
| Update Cart | PUT /api/cart/{id} | ❌ Missing | Screenshot 3 |
| Remove from Cart | DELETE /api/cart/{id} | ❌ Missing | Screenshot 3 |
| Available Slots | GET /api/bookings/available-slots | ❌ Missing | Screenshot 6-7, 10-11 |
| Instant Booking | POST /api/bookings/instant | ✅ Ready | Screenshot 3-5 |
| Scheduled Booking | POST /api/bookings/scheduled | ✅ Ready | Screenshot 6-9 |
| Recurring Booking | POST /api/bookings/recurring | ✅ Ready | Screenshot 10-13 |
| Get Booking Details | GET /api/bookings/{id} | ❌ Missing | Screenshot 3-5, 8-9, 12-13 |
| Cancel Booking | DELETE /api/bookings/{id} | ✅ Ready | Later screens |
| Coupons | GET /api/coupons | ✅ Ready | Screenshot 3-13 |
| Validate Coupon | POST /api/coupons/validate | ✅ Ready | Screenshot 3-13 |
| Addresses | GET/POST/PUT/DELETE | ✅ Ready | Screenshot 2 |
| Service Durations | GET /api/services/{id}/durations | ❌ Missing | Screenshot 10-11 |

---

## 🎯 Priority Action Items

### **MUST CREATE (Critical - App won't work without these)**

1. ✅ **Cart Management** (5 endpoints)
   - Users need to add services to cart before booking
   - Cannot proceed without cart functionality

2. ✅ **Available Slots** (1 endpoint)
   - Scheduled & Recurring bookings need time slot selection
   - Cannot show time picker without this

3. ✅ **Get Booking Details** (1 endpoint)
   - Need to display booking confirmation
   - Cannot show "Review booking" screen without this

### **SHOULD CREATE (Important - Better UX)**

4. ⚠️ **Service Durations** (Enhance existing or new)
   - Better pricing display
   - Duration selection for recurring bookings

---

## 📐 User Flow vs APIs

```
1. Browse Services
   └─ GET /api/services ✅

2. View Service Details  
   └─ GET /api/services/{id} ✅

3. Add to Cart
   └─ POST /api/cart/add ❌ MISSING
   
4. View/Modify Cart
   └─ GET /api/cart ❌ MISSING
   └─ PUT /api/cart/{id} ❌ MISSING
   └─ DELETE /api/cart/{id} ❌ MISSING

5. Select Booking Type (Instant/Scheduled/Recurring)
   └─ Navigation

6. For Scheduled/Recurring:
   - Fetch Available Slots
   └─ GET /api/bookings/available-slots ❌ MISSING

7. Choose Address
   └─ GET /api/user/addresses ✅

8. Apply Coupon
   └─ POST /api/coupons/validate ✅

9. Create Booking
   ├─ POST /api/bookings/instant ✅
   ├─ POST /api/bookings/scheduled ✅
   └─ POST /api/bookings/recurring ✅

10. View Booking Details
    └─ GET /api/bookings/{id} ❌ MISSING

11. Manage Bookings
    ├─ GET /api/bookings ✅
    └─ DELETE /api/bookings/{id} ✅
```

---

## 🔧 Next Steps

I recommend creating these APIs in order of priority:

1. **Cart Management** (5 endpoints) - Most essential
2. **Available Slots** (1 endpoint) - Needed for scheduling
3. **Get Booking Details** (1 endpoint) - For confirmation
4. **Service Durations** (Enhancement) - Nice to have

Total: **7-8 new endpoints needed**

Would you like me to create all these missing APIs now?
