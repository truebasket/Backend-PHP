# Location API - Testing Guide (Mock & Real)

## Overview

The Location API system is designed with **two modes**:

1. **MOCK MODE** (Development/Testing) - Uses predefined mock locations
2. **GOOGLE MAPS MODE** (Production) - Uses real Google Maps API

Switch between them instantly by changing the `LOCATION_PROVIDER` environment variable.

---

## 📋 PART 1: MOCK MODE SETUP (Development)

### Current Status
✅ **Already enabled by default** - Nothing to configure!

### Configuration
In `.env` file:
```dotenv
LOCATION_PROVIDER=mock
```

### Mock Locations Available (13 locations)
- **Noida**: Sector 45, 50, 62
- **Delhi Rohini**: Rohini, Sector 7, 8, 10
- **Delhi Pitampura**: Pitampura, Sector C-1
- **Delhi Dwarka**: Dwarka, Sector 11
- **Ghaziabad**: Indirapuram, Vaishali

### Benefits
✅ No API keys needed  
✅ No rate limits  
✅ Fast responses  
✅ Perfect for development  
✅ Predefined coordinates included  

---

## 🧪 TESTING MOCK MODE

### 1. SEARCH LOCATIONS
**Method:** `GET`  
**Endpoint:** `http://localhost:8000/api/location/search`  
**Headers:** None required  
**Query Params:**
```
q: Rohini (minimum 2 characters)
```

**Test with Postman:**
```
URL: http://localhost:8000/api/location/search?q=rohini
```

**Expected Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 4,
      "area": "Rohini",
      "locality": "Rohini",
      "city": "Delhi",
      "state": "Delhi",
      "latitude": 28.7499,
      "longitude": 77.0323,
      "country": "India"
    },
    {
      "id": 5,
      "area": "Sector 7",
      "locality": "Rohini",
      "city": "Delhi",
      "state": "Delhi",
      "latitude": 28.7529,
      "longitude": 77.0387,
      "country": "India"
    }
  ],
  "provider": "mock"
}
```

**Test Cases:**
```
✓ Search "rohini" - Gets all Rohini locations
✓ Search "noida" - Gets all Noida locations
✓ Search "sector" - Gets all Sector locations
✓ Search "d" - Gets nothing (< 2 chars)
✓ Search "xyz" - Gets empty array (no match)
```

---

### 2. GET LOCATION BY COORDINATES (Reverse Geocoding)
**Method:** `GET`  
**Endpoint:** `http://localhost:8000/api/location/by-coordinates`  

**Query Params:**
```
latitude: 28.7499
longitude: 77.0323
```

**Test with Postman:**
```
URL: http://localhost:8000/api/location/by-coordinates?latitude=28.7499&longitude=77.0323
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "id": 4,
    "area": "Rohini",
    "locality": "Rohini",
    "city": "Delhi",
    "state": "Delhi",
    "latitude": 28.7499,
    "longitude": 77.0323,
    "country": "India"
  },
  "provider": "mock"
}
```

**Test Cases:**
```
✓ Valid coordinates → Returns closest location
✓ Invalid latitude (> 90) → 422 Error
✓ Invalid longitude (> 180) → 422 Error
✓ Coordinates outside service area → May still return data
```

---

### 3. CHECK SERVICE AREA
**Method:** `POST`  
**Endpoint:** `http://localhost:8000/api/location/check-service-area`  

**Request Body:**
```json
{
  "latitude": 28.7499,
  "longitude": 77.0323
}
```

**Expected Response:**
```json
{
  "success": true,
  "data": {
    "is_within_service_area": true,
    "latitude": 28.7499,
    "longitude": 77.0323
  },
  "message": "Location is within service area"
}
```

**Test Cases:**
```
✓ Valid location in Delhi NCR → true
✓ Valid location outside NCR → false
✓ Invalid coordinates → 422 Error
```

---

### 4. GET SERVICE AREAS
**Method:** `GET`  
**Endpoint:** `http://localhost:8000/api/location/service-areas`  

**Expected Response:**
```json
{
  "success": true,
  "data": [
    {
      "name": "Delhi NCR",
      "cities": ["Delhi", "Noida", "Ghaziabad", "Gurugram", "Faridabad"],
      "center": {
        "latitude": 28.6139,
        "longitude": 77.2090
      },
      "radius": 50
    }
  ]
}
```

---

## 🌍 PART 2: GOOGLE MAPS MODE SETUP (Production)

### Step 1: Get Google Maps API Keys

#### Create Project in Google Cloud
1. Go to [Google Cloud Console](https://console.cloud.google.com)
2. Click "Create Project"
3. Enter project name: `Pronto-Location-API`
4. Click "Create"

#### Enable Required APIs
1. Search & enable these APIs:
   - ✅ Places API (for location search)
   - ✅ Geocoding API (for reverse geocoding)
   - ✅ Maps JavaScript API (optional, for frontend)

2. Create API Key:
   - Go to "Credentials" → "Create Credentials" → "API Key"
   - Copy the generated API key

#### Create Separate Keys (Recommended)
Create 3 different API keys for security:

**Key 1: Places API**
- Restrictions:
  - Application type: Web
  - APIs: Places API
  - HTTP referrers: `localhost:8000`, `your-domain.com`

**Key 2: Geocoding API**
- Restrictions:
  - Application type: Web
  - APIs: Geocoding API
  - HTTP referrers: `localhost:8000`, `your-domain.com`

**Key 3: General Maps API**
- Restrictions:
  - Application type: Web
  - APIs: Maps JavaScript API, Maps Static API
  - HTTP referrers: `localhost:8000/*`

---

### Step 2: Configure Environment Variables

Create/Update `.env` file:
```dotenv
# Location Service Provider
LOCATION_PROVIDER=google-maps

# Google Maps API Keys
GOOGLE_MAPS_API_KEY=AIzaSyDxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
GOOGLE_PLACES_API_KEY=AIzaSyDxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
GOOGLE_GEOCODING_API_KEY=AIzaSyDxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

# Cache Configuration
LOCATION_CACHE_ENABLED=true
LOCATION_CACHE_TTL=3600

# Search Configuration
LOCATION_SEARCH_RADIUS=50
LOCATION_MAX_RESULTS=10

# Geolocation (for frontend)
GEOLOCATION_TIMEOUT=10000
GEOLOCATION_HIGH_ACCURACY=true
```

---

### Step 3: Update Service Configuration

File: `config/location.php` (already created)

Verify settings:
```php
'provider' => env('LOCATION_PROVIDER', 'mock'),
'google_maps' => [
    'api_key' => env('GOOGLE_MAPS_API_KEY'),
    'places_api_key' => env('GOOGLE_PLACES_API_KEY'),
    'geocoding_api_key' => env('GOOGLE_GEOCODING_API_KEY'),
],
```

---

## 🧪 TESTING GOOGLE MAPS MODE

### 1. Switch to Google Maps
Update `.env`:
```dotenv
LOCATION_PROVIDER=google-maps
```

### 2. Test Search Endpoint
**Endpoint:** `GET /api/location/search?q=delhi`

**Response (Real API):**
```json
{
  "success": true,
  "data": [
    {
      "id": "ChIJLU7jZCluDTkRMm-lBMGMCWQ",
      "area": "New Delhi",
      "locality": "Delhi",
      "city": "Delhi",
      "state": "India",
      "country": "India",
      "latitude": 28.6328,
      "longitude": 77.2197,
      "formatted_address": "New Delhi, Delhi, India",
      "place_id": "ChIJLU7jZCluDTkRMm-lBMGMCWQ"
    }
  ],
  "provider": "google-maps"
}
```

### 3. Test Reverse Geocoding
**Endpoint:** `GET /api/location/by-coordinates?latitude=28.6139&longitude=77.2090`

**Response:**
```json
{
  "success": true,
  "data": {
    "area": "Sector 1",
    "locality": "Noida",
    "city": "Noida",
    "state": "Uttar Pradesh",
    "country": "India",
    "latitude": 28.6139,
    "longitude": 77.2090,
    "formatted_address": "Sector 1, Noida, Uttar Pradesh 201301, India"
  },
  "provider": "google-maps"
}
```

---

## 🔄 SWITCHING BETWEEN MODES

### From Mock to Google Maps
```bash
# Update .env
LOCATION_PROVIDER=google-maps
GOOGLE_PLACES_API_KEY=YOUR_KEY_HERE
GOOGLE_GEOCODING_API_KEY=YOUR_KEY_HERE

# No code changes needed!
```

### From Google Maps to Mock
```bash
# Update .env
LOCATION_PROVIDER=mock

# API keys can remain, they'll just be ignored
```

---

## 🛡️ FRONTEND IMPLEMENTATION (Browser Geolocation)

### Use Current Location (Client-Side)

**JavaScript Code:**
```javascript
// Get user's current location
if (navigator.geolocation) {
  navigator.geolocation.getCurrentPosition(
    async (position) => {
      const { latitude, longitude } = position.coords;
      
      // Send to backend
      const response = await fetch(
        '/api/location/by-coordinates?latitude=' + latitude + '&longitude=' + longitude,
        {
          headers: {
            'Authorization': 'Bearer YOUR_TOKEN'
          }
        }
      );
      
      const data = await response.json();
      console.log('Location:', data);
    },
    (error) => {
      console.error('Geolocation error:', error.message);
    },
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    }
  );
}
```

**Flutter Code:**
```dart
import 'package:geolocator/geolocator.dart';

Future<void> getCurrentLocation() async {
  try {
    Position position = await Geolocator.getCurrentPosition(
      desiredAccuracy: LocationAccuracy.high,
    );
    
    print('Latitude: ${position.latitude}, Longitude: ${position.longitude}');
    
    // API call
    var response = await http.get(
      Uri.parse('/api/location/by-coordinates?latitude=${position.latitude}&longitude=${position.longitude}'),
    );
  } catch (e) {
    print('Error: $e');
  }
}
```

---

## 📊 TESTING CHECKLIST

### Mock Mode Tests
- [ ] Search with "rohini" returns 4 locations
- [ ] Search with "noida" returns 3 locations
- [ ] Search with "xyz" returns empty array
- [ ] Reverse geocoding returns closest location
- [ ] Service area check works for valid coordinates
- [ ] Cache is working (second request is faster)

### Google Maps Mode Tests
- [ ] Search returns real results from Google Places API
- [ ] Reverse geocoding returns real address data
- [ ] Service area check works correctly
- [ ] Handles rate limits gracefully
- [ ] API keys are not exposed in responses

### Performance Tests
- [ ] Mock mode response time < 100ms
- [ ] Google Maps response time < 1s (with cache)
- [ ] Cache TTL working (600s)
- [ ] Max 10 results returned

---

## 🐛 TROUBLESHOOTING

### Issue: "Unsupported location provider: xyz"
**Solution:** Check `LOCATION_PROVIDER` in `.env` is either `mock` or `google-maps`

### Issue: Google Maps returns 403 error
**Solutions:**
- Verify API keys are correct
- Check API keys have correct restrictions
- Ensure APIs are enabled in Google Cloud Console
- Check billing is enabled on Google Cloud project

### Issue: Coordinates outside service area
**Solution:** Update `config/location.php` service_areas array to include your locations

### Issue: Slow responses
**Solution:** Enable caching:
```dotenv
LOCATION_CACHE_ENABLED=true
LOCATION_CACHE_TTL=3600
```

---

## 📱 APP FLOW (From Screenshots)

```
1. User opens app → "What's your location?"
   ↓
2. Three options:
   a) "Use current location" 
      → Navigator.geolocation 
      → GET /api/location/by-coordinates
   
   b) "Search location" 
      → Type in search box 
      → GET /api/location/search?q=...
   
   c) "Enter manually" 
      → Form with fields
      → Add address via POST /api/user/addresses

3. Selected location → Add to addresses
   ↓
4. Address saved → Show on home page dropdown
```

---

## 🚀 DEPLOYMENT CHECKLIST

- [ ] `.env` has `LOCATION_PROVIDER=google-maps` for production
- [ ] Google Maps API keys configured
- [ ] Service areas updated for your regions
- [ ] Cache enabled for performance
- [ ] Rate limiting setup (if needed)
- [ ] Error handling tested
- [ ] Frontend geolocation permission handling added
- [ ] HTTPS configured for Google Maps
- [ ] API keys rotated regularly

---

## 📞 Support

For issues or questions:
1. Check the troubleshooting section above
2. Review the `app/Services/` files for implementation details
3. Check `config/location.php` for configuration options
4. Review Laravel logs: `storage/logs/laravel.log`
