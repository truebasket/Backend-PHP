# Member Addresses - Postman API Testing Guide

## Setup

### 1. Base URL
```
http://localhost:8000/api
```
OR for live server:
```
https://yourdomain.com/api
```

### 2. Headers (All Requests)
```
Authorization: Bearer {api_token}
Content-Type: application/json
Accept: application/json
```

### 3. Get API Token
First, login to get token:
```
POST http://localhost:8000/api/auth/login
{
  "phone": "+919876543210"
}
```
You'll get OTP response. Then verify OTP to get token.

---

## 5 APIs - Complete Postman Requests

---

## ✅ API #1: LIST ALL MEMBER ADDRESSES

### Request
```
Method: GET
URL: {{base_url}}/user/members/5/addresses

Headers:
Authorization: Bearer {{token}}
Content-Type: application/json
```

### Postman Pre-request Script
```javascript
// No pre-request needed
```

### Postman Test Script
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has data array", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property('data');
    pm.expect(jsonData.data).to.be.an('array');
});

pm.test("Success is true", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.success).to.equal(true);
});
```

### Response (200 OK)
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

---

## ✅ API #2: GET SINGLE ADDRESS (FOR PRE-FILLING EDIT FORM)

### Request
```
Method: GET
URL: {{base_url}}/user/members/5/addresses/1

Headers:
Authorization: Bearer {{token}}
Content-Type: application/json
```

### Postman Test Script
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Data has address details", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.data).to.have.property('label');
    pm.expect(jsonData.data).to.have.property('city');
    pm.expect(jsonData.data).to.have.property('apartment');
});

// Save address_id for next requests
pm.environment.set("address_id", pm.response.json().data.id);
```

### Response (200 OK)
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

---

## ✅ API #3: CREATE NEW MEMBER ADDRESS

### Request
```
Method: POST
URL: {{base_url}}/user/members/5/addresses

Headers:
Authorization: Bearer {{token}}
Content-Type: application/json
```

### Request Body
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
  "is_default": false
}
```

### Postman Pre-request Script
```javascript
// Optional: Generate random apartment number
var random_apt = "Apt_" + Math.floor(Math.random() * 1000);
pm.environment.set("random_apt", random_apt);
```

### Alternative Request Body (Minimal - Only Required Fields)
```json
{
  "label": "Other",
  "city": "Pune",
  "state": "Maharashtra"
}
```

### Alternative Request Body #2 (Home with Details)
```json
{
  "label": "Home",
  "apartment": "101",
  "floor": "1",
  "building_name": "Residency Complex",
  "area": "Andheri",
  "locality": "Mumbai West",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400058",
  "latitude": 19.1136,
  "longitude": 72.8697,
  "is_default": true
}
```

### Postman Test Script
```javascript
pm.test("Status code is 201", function () {
    pm.response.to.have.status(201);
});

pm.test("Address created successfully", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.success).to.equal(true);
    pm.expect(jsonData.message).to.include("created");
});

pm.test("Response has new address ID", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.data).to.have.property('id');
    // Save created address ID
    pm.environment.set("created_address_id", jsonData.data.id);
});
```

### Response (201 Created)
```json
{
  "success": true,
  "message": "Address created successfully",
  "data": {
    "id": 3,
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
    "created_at": "2026-03-19T11:00:00Z",
    "updated_at": "2026-03-19T11:00:00Z"
  }
}
```

### Error Response (422 Validation Failed)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "label": [
      "The label field is required."
    ],
    "city": [
      "The city field is required."
    ]
  }
}
```

---

## ✅ API #4: UPDATE/EDIT ADDRESS

### Request
```
Method: PUT
URL: {{base_url}}/user/members/5/addresses/1

Headers:
Authorization: Bearer {{token}}
Content-Type: application/json
```

### Request Body (Full Update - All Fields)
```json
{
  "label": "Office",
  "apartment": "Suite 502",
  "floor": "5",
  "building_name": "Tech Park Updated",
  "area": "Worli",
  "locality": "Central Mumbai",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400019",
  "latitude": 19.0180,
  "longitude": 72.8200,
  "is_default": true
}
```

### Request Body (Partial Update - Only Modified Fields)
```json
{
  "apartment": "Suite 502",
  "floor": "5",
  "is_default": true
}
```

### Request Body (Update Only Label)
```json
{
  "label": "Gym"
}
```

### Request Body (Set as Default - Auto-unsets Others)
```json
{
  "is_default": true
}
```

### Postman Test Script
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Address updated successfully", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.success).to.equal(true);
    pm.expect(jsonData.message).to.include("updated");
});

pm.test("Updated data reflects changes", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.data.apartment).to.equal("Suite 502");
});
```

### Response (200 OK)
```json
{
  "success": true,
  "message": "Address updated successfully",
  "data": {
    "id": 1,
    "user_member_id": 5,
    "label": "Office",
    "address": null,
    "apartment": "Suite 502",
    "floor": "5",
    "building_name": "Tech Park Updated",
    "area": "Worli",
    "locality": "Central Mumbai",
    "city": "Mumbai",
    "state": "Maharashtra",
    "postal_code": "400019",
    "latitude": 19.018,
    "longitude": 72.82,
    "is_default": true,
    "created_at": "2026-03-19T10:30:00Z",
    "updated_at": "2026-03-19T11:15:00Z"
  }
}
```

### Error Response (404 Not Found)
```json
{
  "success": false,
  "message": "Address not found"
}
```

### Error Response (422 Validation Failed)
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "label": [
      "The label field must be one of: Home, Office, Other"
    ]
  }
}
```

---

## ✅ API #5: DELETE ADDRESS

### Request
```
Method: DELETE
URL: {{base_url}}/user/members/5/addresses/1

Headers:
Authorization: Bearer {{token}}
Content-Type: application/json
```

### NO REQUEST BODY (Leave empty)

### Postman Test Script
```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Address deleted successfully", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.success).to.equal(true);
    pm.expect(jsonData.message).to.include("deleted");
});
```

### Response (200 OK)
```json
{
  "success": true,
  "message": "Address deleted successfully"
}
```

### Error Response (404 Not Found)
```json
{
  "success": false,
  "message": "Address not found"
}
```

---

## 📋 Quick Reference - Copy/Paste URLs

### Copy these URLs directly into Postman:

**API 1 - List:**
```
{{base_url}}/user/members/5/addresses
```

**API 2 - Get Single:**
```
{{base_url}}/user/members/5/addresses/1
```

**API 3 - Create:**
```
{{base_url}}/user/members/5/addresses
```

**API 4 - Update:**
```
{{base_url}}/user/members/5/addresses/1
```

**API 5 - Delete:**
```
{{base_url}}/user/members/5/addresses/1
```

---

## 🔧 Postman Environment Variables Setup

Create these in Postman Environment:

```json
{
  "base_url": "http://localhost:8000/api",
  "token": "YOUR_API_TOKEN_HERE",
  "member_id": "5",
  "address_id": "1"
}
```

Then use in URLs:
```
{{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```

---

## 📝 Testing Sequence

### Step 1: Create Environment Variables
Set `base_url`, `token`, `member_id`

### Step 2: Test API #1 (List)
```
GET {{base_url}}/user/members/{{member_id}}/addresses
```
Copy address ID from response → save as `address_id`

### Step 3: Test API #2 (Get Single)
```
GET {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```
Verify pre-fill data

### Step 4: Test API #3 (Create)
```
POST {{base_url}}/user/members/{{member_id}}/addresses
```
With any request body from above

### Step 5: Test API #4 (Update)
```
PUT {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```
Send updated fields

### Step 6: Test API #5 (Delete)
```
DELETE {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```
No body needed

### Step 7: Verify Deletion
```
GET {{base_url}}/user/members/{{member_id}}/addresses
```
Confirm address is gone

---

## ✅ Validation Rules for Testing

When testing, use these field constraints:

| Field | Valid Examples | Invalid Examples |
|-------|---|---|
| `label` | "Home", "Office", "Other" | "Work", "Bedroom", "Random" |
| `city` | "Mumbai", "Delhi", "Pune" | "" (empty), 51 chars |
| `state` | "Maharashtra", "Delhi", "UP" | "" (empty) |
| `apartment` | "201", "Apt 301", "Suite 501" | - |
| `floor` | "2", "3", "Ground" | - |
| `postal_code` | "400050", "110001" | 21+ chars |
| `latitude` | 19.0596, -45.123 | 91, -91 (out of range) |
| `longitude` | 72.8295, 135.456 | 181, -181 (out of range) |

---

## 🐛 Common Test Scenarios

### Scenario 1: Empty Body (Should Fail)
```
POST {{base_url}}/user/members/5/addresses
Body: {}

Expected: 422 with validation errors
```

### Scenario 2: Missing Required Fields
```
POST {{base_url}}/user/members/5/addresses
Body: {
  "label": "Home"
  // Missing city and state
}

Expected: 422 - city and state required
```

### Scenario 3: Invalid Label
```
PUT {{base_url}}/user/members/5/addresses/1
Body: {
  "label": "Work"  // Invalid - must be Home/Office/Other
}

Expected: 422 - validation error
```

### Scenario 4: Invalid Coordinates
```
POST {{base_url}}/user/members/5/addresses
Body: {
  "label": "Home",
  "city": "Mumbai",
  "state": "Maharashtra",
  "latitude": 95,  // Out of range (-90 to 90)
  "longitude": 72.8295
}

Expected: 422 - latitude validation error
```

### Scenario 5: Non-existent Member
```
GET {{base_url}}/user/members/99999/addresses

Expected: 404 - Member not found
```

### Scenario 6: Non-existent Address
```
GET {{base_url}}/user/members/5/addresses/99999

Expected: 404 - Address not found
```

### Scenario 7: Missing Bearer Token
```
GET {{base_url}}/user/members/5/addresses
(No Authorization header)

Expected: 401 - Unauthorized
```

---

## 📊 Full Example Flow in Postman

### Complete Testing Workflow

**Request 1: List All**
```
Method: GET
URL: http://localhost:8000/api/user/members/5/addresses
Headers: 
  Authorization: Bearer token_here
  Content-Type: application/json
Body: (empty)

Response: Array of addresses
```

**Request 2: Get One**
```
Method: GET
URL: http://localhost:8000/api/user/members/5/addresses/1
Headers: 
  Authorization: Bearer token_here
Response: Single address details
```

**Request 3: Create New**
```
Method: POST
URL: http://localhost:8000/api/user/members/5/addresses
Headers:
  Authorization: Bearer token_here
  Content-Type: application/json
Body:
{
  "label": "New Office",
  "apartment": "101",
  "city": "Delhi",
  "state": "Delhi",
  "is_default": false
}

Response: 201 Created - New address with ID 4
```

**Request 4: Update**
```
Method: PUT
URL: http://localhost:8000/api/user/members/5/addresses/1
Headers:
  Authorization: Bearer token_here
  Content-Type: application/json
Body:
{
  "label": "Updated Home",
  "apartment": "205",
  "is_default": true
}

Response: 200 OK - Updated address
```

**Request 5: Delete**
```
Method: DELETE
URL: http://localhost:8000/api/user/members/5/addresses/1
Headers:
  Authorization: Bearer token_here
Body: (empty)

Response: 200 OK - deleted successfully
```

---

## 🎯 Tips & Tricks

✅ **Use Variables** - Replace hardcoded values with `{{variable_name}}`
✅ **Use Pre-request Scripts** - Set dynamic values before requests
✅ **Use Test Scripts** - Validate responses and extract data
✅ **Save Response Data** - Use `pm.environment.set()` to save IDs
✅ **Create Postman Collections** - Organize all 5 requests together
✅ **Use Different Folders** - Separate Create, Read, Update, Delete
✅ **Monitor Performance** - Check response times in Postman

---

## 📚 Full Request Summary Table

| # | Method | Endpoint | Body | Response |
|---|--------|----------|------|----------|
| 1 | GET | `/user/members/{id}/addresses` | - | Array of addresses |
| 2 | GET | `/user/members/{id}/addresses/{addr_id}` | - | Single address |
| 3 | POST | `/user/members/{id}/addresses` | ✅ Required (label, city, state) | 201 Created |
| 4 | PUT | `/user/members/{id}/addresses/{addr_id}` | ✅ Optional fields | 200 OK |
| 5 | DELETE | `/user/members/{id}/addresses/{addr_id}` | - | 200 OK |

---

## 🚀 Ready to Test!

Import these requests into Postman and test all 5 APIs. Each request has complete body examples and validation tests built in.

**Start with:** API #1 (List) → API #2 (Get) → API #3 (Create) → API #4 (Update) → API #5 (Delete)
