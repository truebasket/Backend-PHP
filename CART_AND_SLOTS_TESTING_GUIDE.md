# Cart & Slots System Testing Guide

## Overview
This guide covers testing for the newly implemented Cart Management and Booking Slots systems, along with enhanced Service duration functionality.

## Prerequisites
- Base URL: `http://localhost:8000/api`
- Auth token obtained from login flow (Bearer token required)
- At least one service exists in database with id=1 (e.g., "Utensils Cleaning")

## Part 1: Service Duration Pricing

### 1.1 Get Service Details with Durations
Returns service info with 4 duration options and pricing tiers.

**Endpoint:** `GET /api/services/{service_id}`

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/services/1" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Utensils Cleaning",
    "category": "cleaning",
    "description": "Professional utensils and dishware cleaning",
    "price": 500,
    "rating": 4.5,
    "reviews_count": 128,
    "duration": 60,
    "is_active": true,
    "durations": [
      {
        "duration": "0.5 hr",
        "duration_minutes": 30,
        "price": 250
      },
      {
        "duration": "1 hr",
        "duration_minutes": 60,
        "price": 500
      },
      {
        "duration": "1.5 hr",
        "duration_minutes": 90,
        "price": 750
      },
      {
        "duration": "2 hr",
        "duration_minutes": 120,
        "price": 1000
      }
    ],
    "created_at": "2026-02-24T10:00:00Z",
    "updated_at": "2026-02-24T10:00:00Z"
  }
}
```

### 1.2 Get Service Durations with Discount Pricing
Returns only durations array with optional discount pricing for bulk hours.

**Endpoint:** `GET /api/services/{service_id}/durations`

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/services/1/durations" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "service_id": 1,
    "service_name": "Utensils Cleaning",
    "base_price": 500,
    "durations": [
      {
        "duration": "0.5 hr",
        "duration_minutes": 30,
        "price": 250,
        "price_discount": 250
      },
      {
        "duration": "1 hr",
        "duration_minutes": 60,
        "price": 500,
        "price_discount": 500
      },
      {
        "duration": "1.5 hr",
        "duration_minutes": 90,
        "price": 750,
        "price_discount": 700
      },
      {
        "duration": "2 hr",
        "duration_minutes": 120,
        "price": 1000,
        "price_discount": 900
      }
    ]
  }
}
```

---

## Part 2: Cart Management System

### Prerequisites for Cart Testing
- User must be authenticated with valid Bearer token
- Cart items use user_id from authenticated request
- Service IDs must exist in services table

### 2.1 View Cart (Get All Items)
Retrieves all items in user's cart with summary totals.

**Endpoint:** `GET /api/cart`

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/cart" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response (Empty Cart):**
```json
{
  "success": true,
  "data": {
    "items": [],
    "summary": {
      "total_items": 0,
      "subtotal": 0,
      "gst": 0,
      "total": 0
    }
  }
}
```

**Example Response (With Items):**
```json
{
  "success": true,
  "data": {
    "items": [
      {
        "id": 1,
        "service_id": 1,
        "service_name": "Utensils Cleaning",
        "quantity": 2,
        "duration": 1,
        "unit_price": 500,
        "total_price": 1000
      },
      {
        "id": 2,
        "service_id": 2,
        "service_name": "Kitchen Cleaning",
        "quantity": 1,
        "duration": 1.5,
        "unit_price": 600,
        "total_price": 900
      }
    ],
    "summary": {
      "total_items": 3,
      "subtotal": 1900,
      "gst": 342,
      "total": 2242
    }
  }
}
```

### 2.2 Add Item to Cart
Adds a new service to cart or updates quantity if same service+duration exists.

**Endpoint:** `POST /api/cart/add`

**Request Body:**
```json
{
  "service_id": 1,
  "quantity": 2,
  "duration": 1,
  "price": 500
}
```

**Example Request:**
```bash
curl -X POST "http://localhost:8000/api/cart/add" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "service_id": 1,
    "quantity": 2,
    "duration": 1,
    "price": 500
  }'
```

**Example Response (New Item):**
```json
{
  "success": true,
  "message": "Item added to cart",
  "data": {
    "id": 1,
    "service_id": 1,
    "quantity": 2,
    "duration": 1,
    "price": 500,
    "total_price": 1000
  }
}
```

**Example Response (Duplicate Detection - Updates Quantity):**
```json
{
  "success": true,
  "message": "Item updated in cart (duplicate detected)",
  "data": {
    "id": 1,
    "service_id": 1,
    "quantity": 4,
    "duration": 1,
    "price": 500,
    "total_price": 2000
  }
}
```

**Error Response (Invalid Service):**
```json
{
  "success": false,
  "message": "Service not found"
}
```

**Error Response (Validation Error):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "service_id": ["The service id field is required."],
    "quantity": ["The quantity must be at least 1."]
  }
}
```

### 2.3 Update Cart Item Quantity
Modifies quantity for a specific cart item.

**Endpoint:** `PUT /api/cart/{cart_item_id}`

**Request Body:**
```json
{
  "quantity": 5
}
```

**Example Request:**
```bash
curl -X PUT "http://localhost:8000/api/cart/1" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "quantity": 5
  }'
```

**Example Response:**
```json
{
  "success": true,
  "message": "Cart item quantity updated",
  "data": {
    "id": 1,
    "service_id": 1,
    "quantity": 5,
    "duration": 1,
    "price": 500,
    "total_price": 2500
  }
}
```

### 2.4 Remove Item from Cart
Deletes a specific item from cart.

**Endpoint:** `DELETE /api/cart/{cart_item_id}`

**Example Request:**
```bash
curl -X DELETE "http://localhost:8000/api/cart/1" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "success": true,
  "message": "Item removed from cart"
}
```

**Error Response (Item Not Found):**
```json
{
  "success": false,
  "message": "Cart item not found"
}
```

### 2.5 Clear Cart
Removes all items from user's cart.

**Endpoint:** `POST /api/cart/clear`

**Example Request:**
```bash
curl -X POST "http://localhost:8000/api/cart/clear" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "success": true,
  "message": "Cart cleared successfully"
}
```

---

## Part 3: Booking Slots & Availability

### Prerequisites for Slots Testing
- Must be authenticated with valid Bearer token
- Date format must be `YYYY-MM-DD`
- Dates cannot be in the past
- Check for existing bookings to verify availability logic

### 3.1 Get Available Time Slots for a Date
Returns 12 predefined time slots with availability status for given date.

**Endpoint:** `GET /api/bookings/available-slots?date=YYYY-MM-DD`

**Query Parameters:**
- `date` (required): Date in format YYYY-MM-DD (e.g., 2026-02-28)

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/bookings/available-slots?date=2026-02-28" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response (All Slots Available):**
```json
{
  "success": true,
  "data": {
    "date": "2026-02-28",
    "day": "Saturday",
    "available_count": 12,
    "booked_count": 0,
    "slots": [
      {
        "slot_start": "02:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "03:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "03:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "04:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "04:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "05:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "05:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "06:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "06:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "07:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "07:30 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "08:00 PM",
        "available": true,
        "status": "available"
      }
    ]
  }
}
```

**Example Response (Some Slots Booked):**
```json
{
  "success": true,
  "data": {
    "date": "2026-02-28",
    "day": "Saturday",
    "available_count": 10,
    "booked_count": 2,
    "slots": [
      {
        "slot_start": "02:30 PM",
        "available": false,
        "status": "booked"
      },
      {
        "slot_start": "03:00 PM",
        "available": true,
        "status": "available"
      },
      {
        "slot_start": "03:30 PM",
        "available": false,
        "status": "booked"
      },
      ...
    ]
  }
}
```

**Error Response (Invalid Date Format):**
```json
{
  "success": false,
  "message": "Invalid date format. Use YYYY-MM-DD"
}
```

**Error Response (Date in Past):**
```json
{
  "success": false,
  "message": "Cannot book for past dates"
}
```

### 3.2 Get Available Dates (30-Day Calendar)
Returns next 30 days with availability flag indicating if at least 1 slot is available.

**Endpoint:** `GET /api/bookings/available-dates`

**Example Request:**
```bash
curl -X GET "http://localhost:8000/api/bookings/available-dates" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Accept: application/json"
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "dates": [
      {
        "date": "2026-02-25",
        "day": "Wednesday",
        "has_availability": true,
        "available_slots": 12
      },
      {
        "date": "2026-02-26",
        "day": "Thursday",
        "has_availability": true,
        "available_slots": 10
      },
      {
        "date": "2026-02-27",
        "day": "Friday",
        "has_availability": true,
        "available_slots": 12
      },
      {
        "date": "2026-02-28",
        "day": "Saturday",
        "has_availability": false,
        "available_slots": 0
      },
      ...
    ]
  }
}
```

---

## Part 4: Integration Testing Scenarios

### Scenario 1: Browse → Add to Cart → View Cart → Checkout
Complete user shopping flow.

```bash
# Step 1: Get services list
curl -X GET "http://localhost:8000/api/services?limit=10" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Step 2: Get service details with durations
curl -X GET "http://localhost:8000/api/services/1" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Step 3: Add service to cart with selected duration
curl -X POST "http://localhost:8000/api/cart/add" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "service_id": 1,
    "quantity": 1,
    "duration": 1,
    "price": 500
  }'

# Step 4: Add another service
curl -X POST "http://localhost:8000/api/cart/add" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "service_id": 2,
    "quantity": 1,
    "duration": 1.5,
    "price": 600
  }'

# Step 5: View complete cart
curl -X GET "http://localhost:8000/api/cart" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Step 6: Check available dates
curl -X GET "http://localhost:8000/api/bookings/available-dates" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Step 7: Check slots for selected date
curl -X GET "http://localhost:8000/api/bookings/available-slots?date=2026-02-28" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"
```

### Scenario 2: Multiple Items with Quantity Adjustment
Adding same service multiple times (tests duplicate detection).

```bash
# Add service first time
curl -X POST "http://localhost:8000/api/cart/add" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "service_id": 1,
    "quantity": 1,
    "duration": 1,
    "price": 500
  }'

# Add same service again - should update quantity to 2
curl -X POST "http://localhost:8000/api/cart/add" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "service_id": 1,
    "quantity": 1,
    "duration": 1,
    "price": 500
  }'

# View cart - quantity should be 2
curl -X GET "http://localhost:8000/api/cart" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Manually update quantity
curl -X PUT "http://localhost:8000/api/cart/1" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "quantity": 5
  }'
```

### Scenario 3: Recurring Booking Slot Blocking
Tests that recurring bookings block slots correctly.

```bash
# First, create a recurring booking on Mondays
curl -X POST "http://localhost:8000/api/bookings/recurring" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "services": [1],
    "address_id": 1,
    "start_date": "2026-02-23",
    "end_date": "2026-03-09",
    "selected_days": ["Monday"],
    "duration": 1,
    "notes": "Weekly recurring"
  }'

# Then check slots on a Monday - should show some slots as booked
curl -X GET "http://localhost:8000/api/bookings/available-slots?date=2026-03-02" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"

# Check slots on Tuesday - should all be available (not in recurring pattern)
curl -X GET "http://localhost:8000/api/bookings/available-slots?date=2026-03-03" \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN"
```

---

## Database Migration

Before using Cart functionality, run the database migration:

```bash
php artisan migrate
```

This creates the `carts` table with schema:
```sql
CREATE TABLE carts (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT NOT NULL,
  service_id BIGINT NOT NULL,
  quantity INT DEFAULT 1,
  duration DECIMAL(3,1),
  price DECIMAL(10,2),
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (service_id) REFERENCES services(id)
)
```

---

## Common Test Cases & Expected Results

| Test Case | Input | Expected Result |
|-----------|-------|-----------------|
| Add item to empty cart | service_id=1, qty=1 | Item created, summary totals calculated |
| Add duplicate (same service+duration) | Same service_id+duration twice | Quantity incremented, cart_id stays same |
| Add different duration of same service | service_id=1, duration=1, then duration=1.5 | Two separate cart items (different duration) |
| Update cart qty to 0 | qty=0 in PUT | Validation error or item removed |
| Remove non-existent cart item | cart_item_id=999 | 404 error, item not found |
| Check slots for past date | date=2026-02-15 (past) | Error: Cannot book for past dates |
| Check slots matching recurring booking | Recurring on Mondays | Slots on Mondays show as booked |
| Clear cart then check | POST /cart/clear, GET /cart | Items array empty, summary all zeroes |
| GST calculation | Subtotal=1000 | GST=180, Total=1180 (18% tax) |

---

## Postman Collection Export
For easier testing in Postman, all requests are structured as:
- Auth: Bearer Token
- Headers: Content-Type: application/json, Accept: application/json
- Base URL: {{base_url}}/api
- Variables: {{base_url}}, {{auth_token}}, {{cart_item_id}}, {{service_id}}, {{booking_date}}

---

## Troubleshooting

### Cart is Empty After Adding Items
- Verify user authentication token is valid
- Check that service_id exists in services table
- Ensure cart table migration has been run: `php artisan migrate`

### Slots Showing Booked But No Bookings Exist
- Check for recurring bookings that match the date's day name
- Verify booking dates are in correct format (YYYY-MM-DD)
- Check booking status is not "cancelled"

### Different Durations Not Showing in Pricing
- Confirm base service price is set in services table
- Duration multipliers are: 0.5 (50%), 1 (100%), 1.5 (150%), 2 (200%)
- Check that service response includes durations array

### 401 Unauthorized on Cart Endpoints
- Verify Bearer token is valid and not expired
- Check token is included in Authorization header: `Authorization: Bearer YOUR_TOKEN`
- Confirm user still exists in database

