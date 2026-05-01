# Member Addresses API Documentation

## Overview
Member-specific address management allows users to store different addresses for each member they book services for. Unlike user addresses (shared), member addresses are unique to each member and can be used when booking services for that specific member.

## Base URL
```
https://pronto.local/api/user/members/{member_id}/addresses
```

## Authentication
All endpoints require Bearer token authentication header:
```
Authorization: Bearer {api_token}
```

---

## Endpoints

### 1. List All Member Addresses
**Endpoint:** `GET /api/user/members/{member_id}/addresses`

**Description:** Get all addresses for a specific member

**Parameters:**
- `member_id` (URL): ID of the member (required)

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_member_id": 5,
      "label": "Home",
      "address": null,
      "apartment": "201",
      "floor": "2",
      "building_name": "Green Heights",
      "area": "Bandra",
      "locality": "Mumbai East",
      "city": "Mumbai",
      "state": "Maharashtra",
      "postal_code": "400050",
      "latitude": 19.0596,
      "longitude": 72.8295,
      "is_default": true,
      "created_at": "2026-03-19T10:30:00Z",
      "updated_at": "2026-03-19T10:30:00Z"
    },
    {
      "id": 2,
      "user_member_id": 5,
      "label": "Office",
      "address": null,
      "apartment": "Suite 501",
      "floor": "5",
      "building_name": "Tech Park",
      "area": "Worli",
      "locality": "Central Mumbai",
      "city": "Mumbai",
      "state": "Maharashtra",
      "postal_code": "400018",
      "latitude": 19.0176,
      "longitude": 72.8194,
      "is_default": false,
      "created_at": "2026-03-19T10:35:00Z",
      "updated_at": "2026-03-19T10:35:00Z"
    }
  ],
  "count": 2
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Member not found"
}
```

---

### 2. Create Member Address
**Endpoint:** `POST /api/user/members/{member_id}/addresses`

**Description:** Create a new address for a member

**Parameters:**
- `member_id` (URL): ID of the member (required)

**Request Body:**
```json
{
  "label": "Home",
  "apartment": "201",
  "floor": "2",
  "building_name": "Green Heights",
  "area": "Bandra",
  "locality": "Mumbai East",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400050",
  "latitude": 19.0596,
  "longitude": 72.8295,
  "is_default": true
}
```

**Validation Rules:**
- `label` (required): Must be one of: `Home`, `Office`, `Other`
- `city` (required): Max 50 characters
- `state` (required): Max 50 characters
- `apartment` (optional): Max 50 characters
- `floor` (optional): Max 50 characters
- `building_name` (optional): Max 100 characters
- `area` (optional): Max 100 characters
- `locality` (optional): Max 100 characters
- `postal_code` (optional): Max 20 characters
- `latitude` (optional): Between -90 and 90
- `longitude` (optional): Between -180 and 180
- `is_default` (optional): Boolean

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Address created successfully",
  "data": {
    "id": 1,
    "user_member_id": 5,
    "label": "Home",
    "address": null,
    "apartment": "201",
    "floor": "2",
    "building_name": "Green Heights",
    "area": "Bandra",
    "locality": "Mumbai East",
    "city": "Mumbai",
    "state": "Maharashtra",
    "postal_code": "400050",
    "latitude": 19.0596,
    "longitude": 72.8295,
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z",
    "updated_at": "2026-03-19T10:30:00Z"
  }
}
```

**Error Response (422 Validation Error):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "label": ["The label field is required."],
    "city": ["The city field is required."]
  }
}
```

**Error Response (404 Member not found):**
```json
{
  "success": false,
  "message": "Member not found"
}
```

---

### 3. Get Single Member Address
**Endpoint:** `GET /api/user/members/{member_id}/addresses/{address_id}`

**Description:** Get details of a specific address for a member

**Parameters:**
- `member_id` (URL): ID of the member (required)
- `address_id` (URL): ID of the address (required)

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_member_id": 5,
    "label": "Home",
    "address": null,
    "apartment": "201",
    "floor": "2",
    "building_name": "Green Heights",
    "area": "Bandra",
    "locality": "Mumbai East",
    "city": "Mumbai",
    "state": "Maharashtra",
    "postal_code": "400050",
    "latitude": 19.0596,
    "longitude": 72.8295,
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z",
    "updated_at": "2026-03-19T10:30:00Z"
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Address not found"
}
```

---

### 4. Update Member Address
**Endpoint:** `PUT /api/user/members/{member_id}/addresses/{address_id}`

**Description:** Update an existing address for a member

**Parameters:**
- `member_id` (URL): ID of the member (required)
- `address_id` (URL): ID of the address (required)

**Request Body:**
```json
{
  "label": "Office",
  "apartment": "Suite 501",
  "floor": "5",
  "building_name": "Tech Park",
  "area": "Worli",
  "locality": "Central Mumbai",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400018",
  "latitude": 19.0176,
  "longitude": 72.8194,
  "is_default": true
}
```

**Validation Rules:** (Same as Create - all fields optional for updates)

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Address updated successfully",
  "data": {
    "id": 1,
    "user_member_id": 5,
    "label": "Office",
    "address": null,
    "apartment": "Suite 501",
    "floor": "5",
    "building_name": "Tech Park",
    "area": "Worli",
    "locality": "Central Mumbai",
    "city": "Mumbai",
    "state": "Maharashtra",
    "postal_code": "400018",
    "latitude": 19.0176,
    "longitude": 72.8194,
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z",
    "updated_at": "2026-03-19T10:45:00Z"
  }
}
```

**Error Response (422 Validation Error):**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "city": ["The city field is required."]
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Address not found"
}
```

---

### 5. Delete Member Address
**Endpoint:** `DELETE /api/user/members/{member_id}/addresses/{address_id}`

**Description:** Delete an address for a member

**Parameters:**
- `member_id` (URL): ID of the member (required)
- `address_id` (URL): ID of the address (required)

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Address deleted successfully"
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Address not found"
}
```

---

## Usage Flow

### Complete Booking for Someone Else with Member Address:

**Step 1: Get Members**
```bash
GET /api/user/members
```

**Step 2: Get Member's Addresses**
```bash
GET /api/user/members/{member_id}/addresses
```

**Step 3: Create Address for Member (if needed)**
```bash
POST /api/user/members/{member_id}/addresses
{
  "label": "Home",
  "apartment": "201",
  "city": "Mumbai",
  "state": "Maharashtra"
}
```

**Step 4: Add Services to Cart**
```bash
POST /api/cart/add
{
  "service_id": 1,
  "duration": 2
}
```

**Step 5: Create Booking with Member Address**
```bash
POST /api/bookings/instant
{
  "cart_items": [1],
  "booked_for_member_id": 5,
  "booked_for_address_id": 1,
  "address_id": 1
}
```

---

## Default Address Behavior

When you set `is_default: true` for an address:
- All other addresses for that member will automatically have `is_default` set to `false`
- When booking for a member, the default address is pre-selected in the UI
- Only **one address per member can be default** at a time

---

## Key Differences: User Addresses vs Member Addresses

| Feature | User Addresses | Member Addresses |
|---------|---|---|
| **API Endpoint** | `/api/addresses` | `/api/user/members/{member_id}/addresses` |
| **Owned By** | User (shared) | Individual Member |
| **Use Case** | User's own home/office | Family member's different location |
| **Multiple Addresses** | Yes | Yes, per member |
| **Booking Usage** | `address_id` | `booked_for_address_id` |
| **Default Behavior** | One default per user | One default per member |

---

## Testing with Postman

### Import Collection
See `Pronto-API-Collection.postman_collection.json` for ready-to-use requests

### Test Scenario 1: Create and List Member Addresses
```bash
# 1. Login and get token
POST /auth/login

# 2. Get members
GET /user/members

# 3. Create member address
POST /user/members/1/addresses
{
  "label": "Home",
  "apartment": "101",
  "city": "Mumbai",
  "state": "Maharashtra"
}

# 4. List member addresses
GET /user/members/1/addresses
```

### Test Scenario 2: Update and Delete
```bash
# 1. Update address
PUT /user/members/1/addresses/1
{
  "label": "Office",
  "is_default": true
}

# 2. Get updated address
GET /user/members/1/addresses/1

# 3. Delete address
DELETE /user/members/1/addresses/1

# 4. Verify deleted
GET /user/members/1/addresses
```

---

## Error Handling

### Common Errors:

**401 Unauthorized**
- Solution: Include valid Bearer token in Authorization header

**422 Validation Failed**
- Solution: Check request body for required/invalid fields

**404 Not Found**
- Solution: Verify member_id and address_id exist and belong to authenticated user

---

## Integration with Booking APIs

The booking system now supports member-specific addresses:

**Create Booking for Member:**
```json
{
  "booked_for_member_id": 5,
  "booked_for_address_id": 1,
  "address_id": 1
}
```

**WhatsApp Notification Includes Member Address:**
```
✓ Service booked for your family member
✓ Location details pulled from member's address
✓ Address saved in booking record for reference
```

---

## Summary

✅ All 5 member address endpoints implemented
✅ Same structure as user addresses but member-specific
✅ Supports default address management
✅ Fully integrated with booking system
✅ Ready for "book for someone else" UI flow
