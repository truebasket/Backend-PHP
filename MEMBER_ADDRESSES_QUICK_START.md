# Member Addresses - Quick Start Guide

## What are Member Addresses?

When you book a service for a family member (using "Book for Someone Else"), each member can now have their own separate addresses stored in the system. This is different from user addresses, which are shared across the app.

**Example:** Your family member Priya lives at two locations:
- **Home:** Bandra (where she sleeps)
- **Office:** Worli (where she works)

Instead of managing one shared address, you can now store both separately for Priya and select which one to use when booking a service for her.

---

## API Endpoints at a Glance

| Method | Endpoint | Purpose |
|--------|----------|---------|
| `GET` | `/api/user/members/{member_id}/addresses` | List all addresses for a member |
| `POST` | `/api/user/members/{member_id}/addresses` | Create a new address for a member |
| `GET` | `/api/user/members/{member_id}/addresses/{address_id}` | Get a specific address |
| `PUT` | `/api/user/members/{member_id}/addresses/{address_id}` | Edit an address |
| `DELETE` | `/api/user/members/{member_id}/addresses/{address_id}` | Delete an address |

---

## Step-by-Step: Booking for Someone Else with Member Address

### Step 1: Get Your Members
```
GET /api/user/members

Response:
{
  "data": [
    { "id": 5, "name": "Priya", "phone": "...", "relationship": "Sister" }
  ]
}
```
**Note:** Member ID = `5`

### Step 2: Get Member's Addresses
```
GET /api/user/members/5/addresses

Response:
{
  "data": [
    { "id": 1, "label": "Home", "city": "Mumbai", "is_default": true },
    { "id": 2, "label": "Office", "city": "Mumbai", "is_default": false }
  ]
}
```
**Note:** Address ID = `1` or `2`

### Step 3: Add Service to Cart
```
POST /api/cart/add
{
  "service_id": 1,
  "duration": 2
}
```

### Step 4: Create Booking for Member at Specific Address
```
POST /api/bookings/instant
{
  "cart_items": [1],
  "booked_for_member_id": 5,
  "booked_for_address_id": 1,
  "address_id": 1
}
```
✅ Service now booked for Priya at her Home address (ID 1)

---

## Common Operations

### Create an Address for a Member
```bash
POST /api/user/members/5/addresses

{
  "label": "Home",
  "apartment": "201",
  "floor": "2",
  "building_name": "Green Heights",
  "area": "Bandra",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400050",
  "latitude": 19.0596,
  "longitude": 72.8295,
  "is_default": true
}
```

**Response:**
```json
{
  "success": true,
  "message": "Address created successfully",
  "data": {
    "id": 1,
    "user_member_id": 5,
    "label": "Home",
    "city": "Mumbai",
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z"
  }
}
```

---

### Edit Member Address
```bash
PUT /api/user/members/5/addresses/1

{
  "label": "Office",
  "apartment": "Suite 501",
  "floor": "5",
  "city": "Mumbai",
  "is_default": true
}
```

---

### Delete Member Address
```bash
DELETE /api/user/members/5/addresses/1

Response:
{
  "success": true,
  "message": "Address deleted successfully"
}
```

---

## Address Labels

Choose one when creating or editing:
- **Home** - Residential address
- **Office** - Work address
- **Other** - Any other location

---

## Default Address Behavior

✅ Only **ONE address per member can be default**

When you set `is_default: true` for an address:
- All other addresses for that member automatically become `is_default: false`
- This new address is pre-selected in the UI when booking
- Frontend can mark it with a "Default" badge

---

## Required vs Optional Fields

### Always Required:
- `label` (Home/Office/Other)
- `city`
- `state`

### Optional but Recommended:
- `apartment`
- `floor`
- `building_name`
- `area`
- `locality`
- `postal_code`
- `latitude` / `longitude` (for map integration)

---

## Backend Integration Points

### When Member Address is Used:

**1. Database Storage**
```sql
-- Stored in member_addresses table
- user_member_id (FK to user_members)
- All address fields
- is_default flag
- timestamps
```

**2. In Bookings**
```php
// Booking model gets booked_for_address_id
$booking->booked_for_address_id = 1; // Member's specific address
$booking->save();
```

**3. WhatsApp Notification**
```php
// Notification includes member's specific address
"Service booked for Priya at: Green Heights, Bandra, Mumbai"
```

---

## Frontend Flow

```
App Loading
    ↓
User selects "Book for Someone Else"
    ↓
Shows list of members (GET /members)
    ↓
User selects member "Priya"
    ↓
Shows Priya's addresses (GET /members/5/addresses)
    ↓
User can:
  • Select existing address
  • Add new address (+)
  • Edit address (...)
  • Delete address (trash)
    ↓
User selects service and books
    ↓
API call: POST /bookings/instant
  with booked_for_member_id + booked_for_address_id
    ↓
✓ Booking confirmed with member-specific address
```

---

## Error Handling

### Member Not Found (404)
```json
{
  "success": false,
  "message": "Member not found"
}
```
**Fix:** Verify member_id belongs to authenticated user

### Address Not Found (404)
```json
{
  "success": false,
  "message": "Address not found"
}
```
**Fix:** Verify address_id belongs to specified member_id

### Validation Error (422)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "city": ["The city field is required."],
    "label": ["The label field must be one of: Home, Office, Other"]
  }
}
```
**Fix:** Check request body for required/valid fields

### Unauthorized (401)
```json
{
  "success": false,
  "message": "Unauthorized"
}
```
**Fix:** Include valid Bearer token in Authorization header

---

## Testing with Postman

### 1. Get Members
```
GET {{base_url}}/user/members
Authorization: Bearer {{token}}
```

### 2. Create Member Address
```
POST {{base_url}}/user/members/{{member_id}}/addresses
Authorization: Bearer {{token}}
Content-Type: application/json

{
  "label": "Home",
  "apartment": "201",
  "city": "Mumbai",
  "state": "Maharashtra",
  "is_default": true
}
```

### 3. List Member Addresses
```
GET {{base_url}}/user/members/{{member_id}}/addresses
Authorization: Bearer {{token}}
```

### 4. Update Address
```
PUT {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
Authorization: Bearer {{token}}
Content-Type: application/json

{
  "label": "Office",
  "is_default": true
}
```

### 5. Delete Address
```
DELETE {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
Authorization: Bearer {{token}}
```

---

## Database Schema

```sql
CREATE TABLE member_addresses (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_member_id BIGINT NOT NULL (FK to user_members.id),
    label VARCHAR(50) NOT NULL (Home/Office/Other),
    address TEXT NULLABLE,
    apartment VARCHAR(50) NULLABLE,
    floor VARCHAR(50) NULLABLE,
    building_name VARCHAR(100) NULLABLE,
    area VARCHAR(100) NULLABLE,
    locality VARCHAR(100) NULLABLE,
    city VARCHAR(50) NOT NULL,
    state VARCHAR(50) NOT NULL,
    postal_code VARCHAR(20) NULLABLE,
    latitude DECIMAL(10,8) NULLABLE,
    longitude DECIMAL(11,8) NULLABLE,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    INDEX(user_member_id),
    INDEX(is_default)
);
```

---

## Key Features Implemented

✅ Separate address storage per member
✅ Support for multiple addresses per member
✅ Default address selection (only 1 per member)
✅ Full CRUD operations
✅ Bearer token authentication
✅ Parameter validation
✅ Authorization checks (member must belong to user)
✅ Eager loading support for performance
✅ Timestamps for auditing
✅ Cascade delete (addresses deleted when member deleted)

---

## Next Steps

1. **Test in Postman** - Use the API collection
2. **Frontend Integration** - Build member addresses UI
3. **Booking Integration** - Use `booked_for_address_id` in bookings
4. **WhatsApp Notifications** - Include member address in messages
5. **Google Maps** - Show member addresses on map using latitude/longitude

---

## Support

For questions or issues with member addresses API:
- Check [MEMBER_ADDRESSES_API.md](MEMBER_ADDRESSES_API.md) for detailed endpoint docs
- Review [test-member-addresses-model.php](test-member-addresses-model.php) for working examples
- Test locally first before deploying to live server
