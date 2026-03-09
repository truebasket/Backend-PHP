# Recurring Booking - Edit & View Implementation

## ✅ What's Now Available

Based on your screenshot showing the cart with recurring booking and **Edit** button, here's what you can do:

---

## 📋 API ENDPOINTS

### **1. GET Single Booking (NEW)** ✅
```
GET /api/bookings/{booking_id}
Authorization: Bearer {token}
```

**Purpose:** Retrieve booking details for cart/confirmation display

**Response Example (Recurring Booking):**
```json
{
  "success": true,
  "data": {
    "id": 3,
    "booking_type": "recurring",
    "status": "pending",
    "services": [
      {
        "booking_service_id": 1,
        "service_id": 1,
        "name": "Utensils",
        "quantity": 1,
        "price": 49,
        "service_price": 49,
        "total_price": 49
      }
    ],
    "address": {
      "id": 1,
      "label": "Home",
      "full_address": "201, Ganpali, Pocket 25, D-1/10A Budh Vihar",
      "city": "Delhi",
      "state": "Delhi",
      "postal_code": "110086"
    },
    "bill_details": {
      "subtotal": 49,
      "gst": 16.02,
      "total": 65.02
    },
    "coupon": null,
    "booking_details": {
      "type": "recurring",
      "frequency": "Everyday",
      "selected_days": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
      "start_date": "2026-02-09",
      "end_date": "2026-02-12",
      "start_time": "7:30 AM",
      "duration": "1 hr",
      "total_visits": 4,
      "subtotal_per_visit": 49,
      "gst_per_visit": 16.02,
      "total_per_visit": 65.02,
      "grand_total": 260.08
    }
  }
}
```

**Data Mapping to Screenshot:**
```
Response.data.booking_details.frequency        → "Days selected: Everyday"
Response.data.booking_details.start_time        → "Start at: 7:30 AM"
Response.data.booking_details.duration          → "Duration: 1 hr"
Response.data.booking_details.start_date        → "Start: Feb 9"
Response.data.booking_details.end_date          → "Ends: Feb 12"
Response.data.booking_details.total_visits      → "Visits: 4"
Response.data.services[0].name                  → "Utensils"
Response.data.services[0].price                 → "₹49"
```

---

### **2. UPDATE Recurring Booking (ALREADY EXISTS)** ✅
```
PUT /api/bookings/recurring/{booking_id}
Authorization: Bearer {token}
Content-Type: application/json
```

**Purpose:** Edit recurring booking details (when user clicks "Edit" button)

**Request Body (Update Selected Days):**
```json
{
  "selected_days": ["Monday", "Wednesday", "Friday"],
  "time_slot": "3:00 PM"
}
```

**Request Body (Update Duration):**
```json
{
  "duration": "1.5 hr"
}
```

**Request Body (Update Dates):**
```json
{
  "start_date": "2026-02-15",
  "end_date": "2026-03-15"
}
```

**Request Body (Add/Remove Services):**
```json
{
  "services": [
    {
      "service_id": 1,
      "quantity": 1
    },
    {
      "service_id": 5,
      "quantity": 2
    }
  ]
}
```

**Request Body (Update Everything):**
```json
{
  "selected_days": ["Monday", "Wednesday", "Friday", "Saturday"],
  "time_slot": "3:00 PM",
  "start_date": "2026-02-15",
  "end_date": "2026-03-15",
  "duration": "1.5 hr",
  "services": [
    {
      "service_id": 1,
      "quantity": 1
    }
  ],
  "total_visits": 17,
  "subtotal_per_visit": 149,
  "gst_per_visit": 26.82,
  "total_per_visit": 175.82,
  "grand_total": 2988.94
}
```

**Response:**
```json
{
  "success": true,
  "message": "Recurring booking updated successfully",
  "data": {
    "id": 3,
    "booking_type": "recurring",
    "status": "pending",
    "services": [...],
    "address": {...},
    "bill_details": {...},
    "booking_details": {
      "type": "recurring",
      "frequency": "Custom",
      "selected_days": ["Monday", "Wednesday", "Friday", "Saturday"],
      "start_date": "2026-02-15",
      "end_date": "2026-03-15",
      "start_time": "3:00 PM",
      "duration": "1.5 hr",
      "total_visits": 17,
      "subtotal_per_visit": 149,
      "gst_per_visit": 26.82,
      "total_per_visit": 175.82,
      "grand_total": 2988.94
    }
  }
}
```

---

## 📱 How It Works with Your Screenshot

### **Screenshot Flow:**

```
1. User browses services and adds to cart
   
2. Cart shows: "My Cart" → "Recurring" tab selected
   
3. Recurring booking displayed:
   └─ GET /api/bookings/{booking_id}
   └─ Shows all details from response data
   
4. User wants to modify booking:
   └─ Clicks "Edit" button
   
5. App opens editing form pre-filled with current values:
   └─ Days: Everyday
   └─ Time: 7:30 AM
   └─ Duration: 1 hr
   └─ Dates: Feb 9 - Feb 12
   
6. User makes changes and clicks save:
   └─ PUT /api/bookings/recurring/{booking_id}
   └─ Sends updated values
   
7. Updated booking displayed:
   └─ GET /api/bookings/{booking_id} (refresh)
   └─ Shows new values
```

---

## 🔧 Integration Guide

### **Frontend (Flutter/React) Implementation**

#### Display Recurring Booking in Cart:
```javascript
// Get booking details
const response = await fetch(
  '/api/bookings/3',
  {
    headers: { 'Authorization': 'Bearer {token}' }
  }
);
const booking = await response.json();

// Display data
UI.display({
  service_name: booking.data.services[0].name,           // "Utensils"
  service_price: booking.data.services[0].price,         // ₹49
  frequency: booking.data.booking_details.frequency,     // "Everyday"
  start_time: booking.data.booking_details.start_time,   // "7:30 AM"
  duration: booking.data.booking_details.duration,       // "1 hr"
  start_date: booking.data.booking_details.start_date,   // "2026-02-09"
  end_date: booking.data.booking_details.end_date,       // "2026-02-12"
  visits: booking.data.booking_details.total_visits      // 4
});
```

#### Edit Booking:
```javascript
// User clicks Edit, changes values, then calls:
const updateResponse = await fetch(
  '/api/bookings/recurring/3',
  {
    method: 'PUT',
    headers: {
      'Authorization': 'Bearer {token}',
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      selected_days: ['Monday', 'Wednesday', 'Friday'],
      time_slot: '3:00 PM',
      duration: '1.5 hr'
      // ... other fields
    })
  }
);
```

---

## 📊 What Can Be Edited

### **Editable Fields for Recurring Booking:**

| Field | Type | Example |
|-------|------|---------|
| `selected_days` | Array | ["Monday", "Wednesday", "Friday"] |
| `time_slot` | String | "2:30 PM", "3:00 PM" |
| `start_date` | Date | "2026-02-15" |
| `end_date` | Date | "2026-03-15" |
| `duration` | String | "0.5 hr", "1 hr", "1.5 hr" |
| `services` | Array | Array of service_id + quantity |
| `total_visits` | Integer | Calculated based on dates/days |
| `coupon_code` | String | "HELLO", "SAVE20" |
| `subtotal_per_visit` | Float | Calculated |
| `gst_per_visit` | Float | Calculated |
| `total_per_visit` | Float | Calculated |
| `grand_total` | Float | Calculated |

---

## 🎯 Use Cases

### **Use Case 1: User changes schedule**
```
Current: Everyday at 7:30 AM
Changed to: Mon, Wed, Fri at 3:00 PM

PUT /api/bookings/recurring/3
{
  "selected_days": ["Monday", "Wednesday", "Friday"],
  "time_slot": "3:00 PM"
}
```

### **Use Case 2: User extends duration**
```
Current: 1 hr
Changed to: 1.5 hr

PUT /api/bookings/recurring/3
{
  "duration": "1.5 hr",
  "subtotal_per_visit": 199,
  "gst_per_visit": 35.82,
  "total_per_visit": 234.82,
  "grand_total": 3857.52  // Updated based on new rate
}
```

### **Use Case 3: User changes date range**
```
Current: Feb 9 - Feb 12 (4 visits)
Changed to: Feb 15 - Mar 15 (8 visits)

PUT /api/bookings/recurring/3
{
  "start_date": "2026-02-15",
  "end_date": "2026-03-15",
  "total_visits": 8,
  "grand_total": 520.16
}
```

### **Use Case 4: User adds more services**
```
Current: Only Utensils
Added: Sweeping & Mopping

PUT /api/bookings/recurring/3
{
  "services": [
    { "service_id": 1, "quantity": 1 },
    { "service_id": 5, "quantity": 1 }
  ],
  "subtotal_per_visit": 348,  // Updated
  "gst_per_visit": 62.64,
  "total_per_visit": 410.64,
  "grand_total": 1642.56
}
```

---

## ✅ Testing

### **Test 1: Get Recurring Booking in Cart**
```bash
curl -X GET "http://localhost:8000/api/bookings/3" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected:** Full booking details with all nested information

---

### **Test 2: Edit Booking**
```bash
curl -X PUT "http://localhost:8000/api/bookings/recurring/3" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "selected_days": ["Monday", "Wednesday", "Friday"],
    "time_slot": "3:00 PM"
  }'
```

**Expected:** Updated booking returned

---

## 📝 Summary

| Operation | Endpoint | Method | Status |
|-----------|----------|--------|--------|
| View recurring booking in cart | `/api/bookings/{id}` | GET | ✅ NEW |
| Edit recurring booking | `/api/bookings/recurring/{id}` | PUT | ✅ EXISTING |

**Both endpoints are now ready!** 🚀

Your screenshot flow is 100% supported:
- ✅ Displays all booking details in cart
- ✅ Supports editing with "Edit" button
- ✅ Updates all recurring booking parameters
- ✅ Returns updated data for cart display
