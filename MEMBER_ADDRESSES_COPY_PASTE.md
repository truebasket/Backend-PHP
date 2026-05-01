# Member Addresses API - Quick Copy-Paste for Postman

## ⚙️ Setup

### Environment Variables (Create in Postman)
```
base_url = http://localhost:8000/api
token = YOUR_API_TOKEN_HERE
member_id = 5
address_id = 1
```

### Headers (Use for ALL requests)
```
Authorization: Bearer {{token}}
Content-Type: application/json
Accept: application/json
```

---

## 🔴 API #1: LIST ALL ADDRESSES

```
GET {{base_url}}/user/members/{{member_id}}/addresses
```

**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
```

**Body:** Empty (GET request)

**Example:** 
```
GET http://localhost:8000/api/user/members/5/addresses
```

---

## 🟡 API #2: GET SINGLE ADDRESS

```
PUT {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```

**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
```

**Body:** Empty (GET request)

**Example:**
```
GET http://localhost:8000/api/user/members/5/addresses/1
```

---

## 🟢 API #3: CREATE NEW ADDRESS

```
POST {{base_url}}/user/members/{{member_id}}/addresses
```

**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
```

**Body (Option 1 - Complete):**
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

**Body (Option 2 - Minimal, Only Required Fields):**
```json
{
  "label": "Office",
  "city": "Pune",
  "state": "Maharashtra"
}
```

**Body (Option 3 - Office with Details):**
```json
{
  "label": "Office",
  "apartment": "Suite 501",
  "floor": "5",
  "building_name": "Tech Park",
  "area": "Worli",
  "city": "Mumbai",
  "state": "Maharashtra",
  "postal_code": "400018",
  "is_default": false
}
```

**Example:**
```
POST http://localhost:8000/api/user/members/5/addresses
```

---

## 🔵 API #4: UPDATE/EDIT ADDRESS

```
PUT {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```

**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
```

**Body (Option 1 - Full Update):**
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

**Body (Option 2 - Partial Update - Only Changed Fields):**
```json
{
  "apartment": "Suite 502",
  "floor": "5",
  "is_default": true
}
```

**Body (Option 3 - Change Label Only):**
```json
{
  "label": "Gym"
}
```

**Body (Option 4 - Set as Default):**
```json
{
  "is_default": true
}
```

**Example:**
```
PUT http://localhost:8000/api/user/members/5/addresses/1
```

---

## 🟣 API #5: DELETE ADDRESS

```
DELETE {{base_url}}/user/members/{{member_id}}/addresses/{{address_id}}
```

**Headers:**
```
Authorization: Bearer {{token}}
Content-Type: application/json
```

**Body:** Empty (DELETE request - no body)

**Example:**
```
DELETE http://localhost:8000/api/user/members/5/addresses/1
```

---

## 📋 Complete Testing Workflow

### Copy-paste these one by one into Postman:

### Step 1: LIST
```
Method: GET
URL: http://localhost:8000/api/user/members/5/addresses
Header: Authorization: Bearer YOUR_TOKEN
Body: (empty)
```

### Step 2: GET SINGLE
```
Method: GET
URL: http://localhost:8000/api/user/members/5/addresses/1
Header: Authorization: Bearer YOUR_TOKEN
Body: (empty)
```

### Step 3: CREATE
```
Method: POST
URL: http://localhost:8000/api/user/members/5/addresses
Header: Authorization: Bearer YOUR_TOKEN
Body:
{
  "label": "Home",
  "apartment": "201",
  "city": "Mumbai",
  "state": "Maharashtra",
  "is_default": true
}
```

### Step 4: UPDATE
```
Method: PUT
URL: http://localhost:8000/api/user/members/5/addresses/1
Header: Authorization: Bearer YOUR_TOKEN
Body:
{
  "apartment": "301",
  "floor": "3",
  "is_default": true
}
```

### Step 5: DELETE
```
Method: DELETE
URL: http://localhost:8000/api/user/members/5/addresses/1
Header: Authorization: Bearer YOUR_TOKEN
Body: (empty)
```

---

## 📝 Field Reference

### Label (Choose One)
- `"Home"`
- `"Office"`
- `"Other"`

### Always Required
- `"label"` - One from above
- `"city"` - Max 50 chars
- `"state"` - Max 50 chars

### Optional Fields
- `"apartment"` - Max 50 chars
- `"floor"` - Max 50 chars
- `"building_name"` - Max 100 chars
- `"area"` - Max 100 chars
- `"locality"` - Max 100 chars
- `"postal_code"` - Max 20 chars
- `"latitude"` - -90 to 90
- `"longitude"` - -180 to 180
- `"is_default"` - true/false

---

## ❌ Error Test Cases

### Test: Missing Required Field
```
POST http://localhost:8000/api/user/members/5/addresses
Authorization: Bearer TOKEN
{
  "label": "Home"
  // Missing city and state
}
Expected: 422 - Validation error
```

### Test: Invalid Label
```
PUT http://localhost:8000/api/user/members/5/addresses/1
Authorization: Bearer TOKEN
{
  "label": "Work"
}
Expected: 422 - Label must be Home/Office/Other
```

### Test: Non-existent Member
```
GET http://localhost:8000/api/user/members/99999/addresses
Authorization: Bearer TOKEN
Expected: 404 - Member not found
```

### Test: Non-existent Address
```
GET http://localhost:8000/api/user/members/5/addresses/99999
Authorization: Bearer TOKEN
Expected: 404 - Address not found
```

### Test: Missing Token
```
GET http://localhost:8000/api/user/members/5/addresses
(No Authorization header)
Expected: 401 - Unauthorized
```

---

## ✅ Response Status Codes

| API | Status | Meaning |
|-----|--------|---------|
| LIST | 200 | Success - array returned |
| GET | 200 | Success - single address |
| CREATE | 201 | Success - created |
| UPDATE | 200 | Success - updated |
| DELETE | 200 | Success - deleted |
| Error | 404 | Not found |
| Error | 422 | Validation failed |
| Error | 401 | Unauthorized |

---

## 🎯 Real-World Example URLs

For these examples, assume:
- Base: `http://localhost:8000/api`
- Token: `abc123xyz789`
- Member ID: `5` (Priya)
- Address ID: `1` (her Home address)

### List Priya's addresses:
```
GET http://localhost:8000/api/user/members/5/addresses
Authorization: Bearer abc123xyz789
```

### Get Priya's Home address details:
```
GET http://localhost:8000/api/user/members/5/addresses/1
Authorization: Bearer abc123xyz789
```

### Add new Office address for Priya:
```
POST http://localhost:8000/api/user/members/5/addresses
Authorization: Bearer abc123xyz789
{
  "label": "Office",
  "apartment": "Suite 501",
  "city": "Mumbai",
  "state": "Maharashtra"
}
```

### Edit Priya's Home address apartment number:
```
PUT http://localhost:8000/api/user/members/5/addresses/1
Authorization: Bearer abc123xyz789
{
  "apartment": "301"
}
```

### Delete Priya's Home address:
```
DELETE http://localhost:8000/api/user/members/5/addresses/1
Authorization: Bearer abc123xyz789
```

---

## 🚀 Quick Start

1. **Copy the Postman Collection JSON:**
   - File: `Pronto_Member_Addresses.postman_collection.json`
   - Import into Postman (File → Import)

2. **Set Environment Variables:**
   - `base_url` = `http://localhost:8000/api`
   - `token` = Your API token
   - `member_id` = 5
   - `address_id` = 1

3. **Run the Requests:**
   - Start with API #1 (LIST)
   - Follow sequentially to API #5 (DELETE)
   - Check responses in Postman

4. **That's it!** All 5 APIs are ready to test.

---

## 📱 For Mobile Testers (cURL Commands)

### LIST:
```bash
curl -X GET "http://localhost:8000/api/user/members/5/addresses" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### GET:
```bash
curl -X GET "http://localhost:8000/api/user/members/5/addresses/1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### CREATE:
```bash
curl -X POST "http://localhost:8000/api/user/members/5/addresses" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "label": "Home",
    "city": "Mumbai",
    "state": "Maharashtra"
  }'
```

### UPDATE:
```bash
curl -X PUT "http://localhost:8000/api/user/members/5/addresses/1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "apartment": "301",
    "is_default": true
  }'
```

### DELETE:
```bash
curl -X DELETE "http://localhost:8000/api/user/members/5/addresses/1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

---

## 🎉 Done!

You now have:
✅ All 5 APIs with complete request bodies
✅ Postman Collection ready to import
✅ Example URLs for reference
✅ cURL commands for terminal testing
✅ Error test cases to validate

**Start testing now!** 🚀
