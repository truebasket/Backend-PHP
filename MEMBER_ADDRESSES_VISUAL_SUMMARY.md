# 5 APIs - Visual Summary Card

## 🎯 All 5 Member Address APIs at a Glance

```
┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
┃                  MEMBER ADDRESSES API                       ┃
┃                  (Booking for Someone Else)                 ┃
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛
```

### Base URL
```
http://localhost:8000/api
```

### Headers (Required for ALL requests)
```
Authorization: Bearer {token}
Content-Type: application/json
```

---

## 📋 API #1 - LIST ALL MEMBER ADDRESSES

```
GET /user/members/{member_id}/addresses
```

| Property | Value |
|----------|-------|
| **Method** | GET |
| **URL** | `{{base_url}}/user/members/5/addresses` |
| **Body** | Empty |
| **Status** | 200 OK |
| **Returns** | Array of addresses |

**When to use:** Show all addresses for a member

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "label": "Home",
      "apartment": "201",
      "city": "Mumbai",
      "is_default": true
    }
  ],
  "count": 1
}
```

---

## 📍 API #2 - GET SINGLE ADDRESS

```
GET /user/members/{member_id}/addresses/{address_id}
```

| Property | Value |
|----------|-------|
| **Method** | GET |
| **URL** | `{{base_url}}/user/members/5/addresses/1` |
| **Body** | Empty |
| **Status** | 200 OK |
| **Returns** | Single address object |

**When to use:** Pre-fill edit form with current address data

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "label": "Home",
    "apartment": "201",
    "floor": "2",
    "building_name": "Green Heights",
    "area": "Bandra",
    "city": "Mumbai",
    "state": "Maharashtra",
    "postal_code": "400050",
    "is_default": true
  }
}
```

---

## ➕ API #3 - CREATE NEW ADDRESS

```
POST /user/members/{member_id}/addresses
```

| Property | Value |
|----------|-------|
| **Method** | POST |
| **URL** | `{{base_url}}/user/members/5/addresses` |
| **Body** | Required (see below) |
| **Status** | 201 Created |
| **Returns** | Created address with ID |

**When to use:** Add new address for member

**Request Body (Option 1 - Complete):**
```json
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

**Request Body (Option 2 - Minimal, Required Only):**
```json
{
  "label": "Home",
  "city": "Mumbai",
  "state": "Maharashtra"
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
    "apartment": "201",
    "city": "Mumbai",
    "state": "Maharashtra",
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z"
  }
}
```

---

## ✏️ API #4 - UPDATE ADDRESS

```
PUT /user/members/{member_id}/addresses/{address_id}
```

| Property | Value |
|----------|-------|
| **Method** | PUT |
| **URL** | `{{base_url}}/user/members/5/addresses/1` |
| **Body** | Optional (send only changed fields) |
| **Status** | 200 OK |
| **Returns** | Updated address object |

**When to use:** Edit address details

**Request Body (Option 1 - Update Multiple Fields):**
```json
{
  "apartment": "301",
  "floor": "3",
  "building_name": "Blue Heights",
  "is_default": true
}
```

**Request Body (Option 2 - Update Single Field):**
```json
{
  "apartment": "301"
}
```

**Request Body (Option 3 - Set as Default):**
```json
{
  "is_default": true
}
```

**Response:**
```json
{
  "success": true,
  "message": "Address updated successfully",
  "data": {
    "id": 1,
    "label": "Home",
    "apartment": "301",
    "floor": "3",
    "city": "Mumbai",
    "is_default": true,
    "updated_at": "2026-03-19T11:00:00Z"
  }
}
```

---

## 🗑️ API #5 - DELETE ADDRESS

```
DELETE /user/members/{member_id}/addresses/{address_id}
```

| Property | Value |
|----------|-------|
| **Method** | DELETE |
| **URL** | `{{base_url}}/user/members/5/addresses/1` |
| **Body** | Empty |
| **Status** | 200 OK |
| **Returns** | Success message |

**When to use:** Remove address for member

**Response:**
```json
{
  "success": true,
  "message": "Address deleted successfully"
}
```

---

## 📊 Quick Comparison Table

| API | Method | Endpoint | Body | Response |
|-----|--------|----------|------|----------|
| **#1 List** | GET | `/user/members/{id}/addresses` | - | 200 OK - Array |
| **#2 Get** | GET | `/user/members/{id}/addresses/{addr_id}` | - | 200 OK - Object |
| **#3 Create** | POST | `/user/members/{id}/addresses` | ✅ Required | 201 Created |
| **#4 Update** | PUT | `/user/members/{id}/addresses/{addr_id}` | ✅ Optional | 200 OK |
| **#5 Delete** | DELETE | `/user/members/{id}/addresses/{addr_id}` | - | 200 OK |

---

## 🔑 Field Requirements

### Always Required:
- `label` - "Home", "Office", or "Other"
- `city` - City name (max 50 chars)
- `state` - State name (max 50 chars)

### Optional:
- `apartment` - Apartment/Flat number
- `floor` - Floor number
- `building_name` - Building name
- `area` - Area/Colony name
- `locality` - Locality name
- `postal_code` - Postal code
- `latitude` - GPS latitude (-90 to 90)
- `longitude` - GPS longitude (-180 to 180)
- `is_default` - true/false

---

## 🚀 Testing Sequence

**Step 1:** Run API #1 → Get list of addresses
```
GET /user/members/5/addresses
```

**Step 2:** Run API #2 → Get single address (copy ID from Step 1)
```
GET /user/members/5/addresses/1
```

**Step 3:** Run API #3 → Create new address
```
POST /user/members/5/addresses
```

**Step 4:** Run API #4 → Update address (use address ID from step 3)
```
PUT /user/members/5/addresses/1
```

**Step 5:** Run API #5 → Delete address
```
DELETE /user/members/5/addresses/1
```

**Step 6:** Run API #1 again → Verify deletion
```
GET /user/members/5/addresses
```

---

## ❌ Common Errors

| Error | Cause | Fix |
|-------|-------|-----|
| **401 Unauthorized** | Missing/invalid token | Add valid Bearer token |
| **404 Not Found** | Member/address doesn't exist | Verify member_id & address_id |
| **422 Validation Error** | Missing/invalid fields | Check required fields (label, city, state) |
| **Empty Body** | Used GET instead of required fields | Add request body for POST/PUT |

---

## ✅ Valid Field Values

### Label Values:
```
"Home"
"Office"
"Other"
```

### Example City:
```
"Mumbai"
"Delhi"
"Bangalore"
"Pune"
```

### Example State:
```
"Maharashtra"
"Delhi"
"Karnataka"
"Gujarat"
```

---

## 🎯 Real-World Example

### Scenario: Edit Member Address

```
User: "I want to edit Priya's Office address"

Step 1: Get current address
GET /api/user/members/5/addresses/2
Response: Returns Priya's current office address details

Step 2: User modifies in UI (changes apartment from 501 to 502)
Body: {
  "apartment": "502"
}

Step 3: Send update
PUT /api/user/members/5/addresses/2
Response: 200 OK - Address updated

Step 4: Show updated address to user
Success message: "Address updated successfully"
```

---

## 📱 Postman Setup

### 1. Create Environment
```
base_url = http://localhost:8000/api
token = YOUR_TOKEN_HERE
member_id = 5
address_id = 1
```

### 2. Use in Requests
```
{{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```

### 3. Click Send
Done!

---

## 🔗 Related Files

- **MEMBER_ADDRESSES_API.md** - Complete endpoint documentation
- **MEMBER_ADDRESSES_QUICK_START.md** - Developer quick guide
- **MEMBER_ADDRESSES_COPY_PASTE.md** - Copy-paste request bodies
- **Pronto_Member_Addresses.postman_collection.json** - Postman import

---

## 📌 Key Points

✅ All 5 APIs support "Booking for Someone Else" workflow
✅ Each member can have multiple addresses
✅ Only 1 default address per member (auto-managed)
✅ Bearer token authentication required
✅ Full CRUD operations (Create, Read, Update, Delete)
✅ Proper error handling and validation
✅ Ready for production use

---

## 🎓 Frontend Developer Guide

### What to show in UI:

**List Screen:**
- ✅ All member addresses
- ✅ Default badge on default address
- ✅ 3-dot menu (Edit, Delete)
- ✅ + Add button

**Edit Screen:**
- ✅ Pre-filled form (from API #2)
- ✅ Save button (calls API #4)
- ✅ Back button

**Delete:**
- ✅ Confirmation dialog
- ✅ Delete button (calls API #5)
- ✅ Cancel button

**Add New:**
- ✅ Empty form
- ✅ Save button (calls API #3)

---

**Everything is ready! Start testing with Postman. 🚀**
