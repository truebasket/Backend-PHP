# Location API - Quick Reference

## 🎯 What's Been Set Up

### Files Created
```
config/location.php                                 ← Configuration file
app/Services/LocationServiceInterface.php           ← Interface (contract)
app/Services/MockLocationService.php                ← Mock implementation
app/Services/GoogleMapsLocationService.php          ← Google Maps implementation
app/Services/LocationServiceFactory.php             ← Factory pattern for switching
app/Http/Controllers/Location/LocationController.php ← Updated controller
routes/api.php                                      ← Updated routes
.env                                                ← Added location config
```

---

## ⚡ QUICK START

### Current Mode: MOCK (Development)
No setup needed! Start testing immediately.

**Android/Flutter Testing:**
```dart
// Search locations
GET /api/location/search?q=rohini

// Get location from coordinates
GET /api/location/by-coordinates?latitude=28.7499&longitude=77.0323

// Check if location is in service area
POST /api/location/check-service-area
{
  "latitude": 28.7499,
  "longitude": 77.0323
}
```

---

## 🔧 ARCHITECTURE

### Service Layer Pattern
```
LocationServiceInterface (Contract)
├── MockLocationService (Development)
├── GoogleMapsLocationService (Production)
└── LocationServiceFactory (Switched by LOCATION_PROVIDER)
```

### How It Works
1. Controller calls `LocationServiceFactory::make()`
2. Factory reads `LOCATION_PROVIDER` from config
3. Returns appropriate service (Mock or Google Maps)
4. Controller uses service methods transparently

**Code:**
```php
// LocationController.php
public function __construct()
{
    // Automatically returns the configured service
    $this->locationService = LocationServiceFactory::make();
}

public function search(Request $request)
{
    // Works with both Mock and Google Maps!
    $locations = $this->locationService->search($query);
    return response()->json(['success' => true, 'data' => $locations]);
}
```

---

## 📋 API ENDPOINTS

### 1. Search Locations
```
GET /api/location/search?q=rohini
→ Returns array of matching locations
```

### 2. Get Location by Coordinates
```
GET /api/location/by-coordinates?latitude=28.7499&longitude=77.0323
→ Returns location details (reverse geocoding)
```

### 3. Check Service Area
```
POST /api/location/check-service-area
{ "latitude": 28.7499, "longitude": 77.0323 }
→ Returns { is_within_service_area: true/false }
```

### 4. Get Service Areas
```
GET /api/location/service-areas
→ Returns array of all service areas
```

---

## 🚀 SWITCH TO GOOGLE MAPS

### 1. Get API Keys
- Go to https://console.cloud.google.com
- Create project & enable:
  - Places API
  - Geocoding API
- Create 3 API keys (recommended)

### 2. Update `.env`
```dotenv
LOCATION_PROVIDER=google-maps
GOOGLE_PLACES_API_KEY=AIzaSyD...
GOOGLE_GEOCODING_API_KEY=AIzaSyD...
```

### 3. Done!
No code changes needed. The service automatically switches!

---

## 🧪 MOCK DATA (Current)

### Available Locations (13 mock locations)
**Noida (3):**
- Sector 45 (28.5921, 77.3677)
- Sector 50 (28.5812, 77.3901)
- Sector 62 (28.4595, 77.3848)

**Delhi Rohini (4):**
- Rohini (28.7499, 77.0323)
- Sector 7 (28.7529, 77.0387)
- Sector 8 (28.7539, 77.0412)
- Sector 10 (28.7480, 77.0289)

**Delhi Pitampura (2):**
- Pitampura (28.7289, 77.1101)
- Sector C-1 (28.7301, 77.1089)

**Delhi Dwarka (2):**
- Dwarka (28.5844, 77.0489)
- Sector 11 (28.5921, 77.0345)

**Ghaziabad (2):**
- Indirapuram (28.6139, 77.4123)
- Vaishali (28.6008, 77.3489)

---

## 📱 FLUTTER INTEGRATION

### Search Locations
```dart
final response = await http.get(
  Uri.parse('http://localhost:8000/api/location/search?q=rohini'),
  headers: {'Authorization': 'Bearer $token'},
);

final data = jsonDecode(response.body);
print(data['data']); // List of locations
```

### Get Current Location
```dart
import 'package:geolocator/geolocator.dart';

Future<void> getCurrentLocation() async {
  Position position = await Geolocator.getCurrentPosition();
  
  final response = await http.get(
    Uri.parse('http://localhost:8000/api/location/by-coordinates?latitude=${position.latitude}&longitude=${position.longitude}'),
    headers: {'Authorization': 'Bearer $token'},
  );
}
```

### Check Service Area
```dart
final response = await http.post(
  Uri.parse('http://localhost:8000/api/location/check-service-area'),
  headers: {
    'Authorization': 'Bearer $token',
    'Content-Type': 'application/json',
  },
  body: jsonEncode({
    'latitude': 28.7499,
    'longitude': 77.0323,
  }),
);

final data = jsonDecode(response.body);
print(data['data']['is_within_service_area']); // true or false
```

---

## 🔐 ADDING AUTHENTICATION (Optional)

Currently, location endpoints are **public** (no authentication required).

To require authentication, modify `routes/api.php`:
```php
// Before: Public access
Route::prefix('location')->group(function () {
    Route::get('search', '...');
});

// After: Protected with token
Route::middleware('verify.api.token')->group(function () {
    Route::prefix('location')->group(function () {
        Route::get('search', '...');
    });
});
```

---

## 🛠️ CUSTOMIZATION

### Add New Mock Locations
Edit `app/Services/MockLocationService.php`:
```php
private array $mockLocations = [
    // Add new location here
    ['id' => 14, 'area' => 'Gurugram', 'locality' => '...', ...],
];
```

### Change Service Area Radius
Edit `config/location.php`:
```php
'service_areas' => [
    [
        'name' => 'Delhi NCR',
        'radius' => 100, // Change from 50 to 100 km
    ],
],
```

### Disable Caching
Edit `.env`:
```dotenv
LOCATION_CACHE_ENABLED=false
```

---

## 📊 RESPONSE FORMATS

### Success Response (Search)
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "area": "Sector 45",
      "locality": "Noida",
      "city": "Noida",
      "state": "UP",
      "latitude": 28.5921,
      "longitude": 77.3677,
      "country": "India"
    }
  ],
  "provider": "mock"
}
```

### Error Response
```json
{
  "success": false,
  "message": "Search query must be at least 2 characters",
  "data": []
}
```

---

## 🐛 DEBUGGING

### Check Which Provider is Active
```bash
# Check .env file
grep LOCATION_PROVIDER .env

# Or check response (includes "provider" field)
curl http://localhost:8000/api/location/search?q=rohini
# Look for "provider": "mock" or "provider": "google-maps"
```

### View Logs
```bash
tail -f storage/logs/laravel.log
```

### Test with Artisan
```bash
php artisan tinker

# Test mock service
$service = new App\Services\MockLocationService();
$service->search('rohini');

# Test factory
$service = App\Services\LocationServiceFactory::make();
$service->search('rohini');
```

---

## ✅ TESTING CHECKLIST

- [ ] Mock search returns correct locations
- [ ] Reverse geocoding finds closest location
- [ ] Service area check works
- [ ] Can switch to Google Maps (manually test after API key setup)
- [ ] Cache is working (check response time)
- [ ] Error handling for invalid coordinates
- [ ] Frontend geolocation integration tested

---

## 📚 FILES REFERENCE

| File | Purpose |
|------|---------|
| `config/location.php` | All configuration in one place |
| `app/Services/LocationServiceInterface.php` | Contract for all location services |
| `app/Services/MockLocationService.php` | Development service with 13 mock locations |
| `app/Services/GoogleMapsLocationService.php` | Production service using Google APIs |
| `app/Services/LocationServiceFactory.php` | Switches between services based on config |
| `app/Http/Controllers/Location/LocationController.php` | Main API controller |
| `routes/api.php` | 4 new location endpoints |
| `.env` | Configuration values |

---

## 🎓 LEARNING RESOURCES

- **Design Pattern Used:** Factory Pattern & Strategy Pattern
- **Laravel Concepts:** Service layer, Dependency Injection, Configuration
- **Google Maps APIs:** Places API, Geocoding API
- **Frontend:** Geolocation API (browser native)

---

## 📞 QUICK HELP

**Q: How to test immediately?**  
A: Already setup! Just run `php artisan serve` and test endpoints

**Q: How to use real Google Maps?**  
A: Get API keys, add to `.env`, set `LOCATION_PROVIDER=google-maps`

**Q: How to add new mock locations?**  
A: Edit `app/Services/MockLocationService.php` → `$mockLocations` array

**Q: How to require authentication?**  
A: Wrap routes in `Route::middleware('verify.api.token')` in `routes/api.php`

**Q: Is data being cached?**  
A: Yes! Set `LOCATION_CACHE_ENABLED=true` in `.env` (default: 1 hour)

**Q: Can I use both services?**  
A: Yes, use factory: `LocationServiceFactory::mock()` or `LocationServiceFactory::googleMaps()`
