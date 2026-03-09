# Service Details Fields - Data Format Guide

## New Fields Added to Services Table

### 1. **includes** (JSON Array)
Services that ARE included in the service
```json
"includes": [
  "Sweeping and mopping the staircase",
  "Dusting of railings",
  "Cleaning of light fixtures"
]
```

### 2. **does_not_include** (JSON Array)
Services that are NOT included in the service
```json
"does_not_include": [
  "Carpet cleaning",
  "Wall painting",
  "Window cleaning"
]
```

### 3. **how_its_done** (JSON Array)
Step-by-step process/description
```json
"how_its_done": [
  {
    "step": 1,
    "title": "Sweeping",
    "description": "The staircase up to one floor are swept first"
  },
  {
    "step": 2,
    "title": "Mopping",
    "description": "After sweeping, the staircase is mopped with cleaning solution"
  },
  {
    "step": 3,
    "title": "Drying",
    "description": "The staircase is dried with clean cloth to avoid slipping"
  }
]
```

---

## Database Columns Added

```sql
ALTER TABLE services ADD COLUMN includes JSON NULL;
ALTER TABLE services ADD COLUMN does_not_include JSON NULL;
ALTER TABLE services ADD COLUMN how_its_done JSON NULL;
```

---

## API Response Example

### GET /api/services/1

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Staircase",
    "category": "cleaning",
    "description": "Professional staircase cleaning service",
    "price": 45,
    "rating": 4.5,
    "reviews_count": 150,
    "duration": 60,
    "image_url": "https://example.com/staircase.jpg",
    "is_active": true,
    
    "includes": [
      "Sweeping and mopping the staircase",
      "Dusting of railings",
      "Cleaning of light fixtures"
    ],
    
    "does_not_include": [
      "Carpet cleaning",
      "Wall painting",
      "Window cleaning"
    ],
    
    "how_its_done": [
      {
        "step": 1,
        "title": "Sweeping",
        "description": "The staircase up to one floor are swept first"
      },
      {
        "step": 2,
        "title": "Mopping",
        "description": "After sweeping, the staircase is mopped"
      },
      {
        "step": 3,
        "title": "Drying",
        "description": "Final drying for safety"
      }
    ],
    
    "durations": [
      {"duration": "0.5 hr", "duration_minutes": 30, "price": 22.5},
      {"duration": "1 hr", "duration_minutes": 60, "price": 45},
      {"duration": "1.5 hr", "duration_minutes": 90, "price": 67.5},
      {"duration": "2 hr", "duration_minutes": 120, "price": 90}
    ],
    
    "created_at": "2026-02-25T10:00:00Z",
    "updated_at": "2026-02-25T10:00:00Z"
  }
}
```

---

## How to Insert Data (Example)

### Using PHP/Tinker

```bash
php artisan tinker
```

```php
Service::create([
    'name' => 'Staircase',
    'category' => 'cleaning',
    'description' => 'Professional staircase cleaning',
    'price' => 45,
    'rating' => 4.5,
    'reviews_count' => 150,
    'duration' => 60,
    'image_url' => 'https://example.com/staircase.jpg',
    'is_active' => true,
    'includes' => [
        'Sweeping and mopping the staircase',
        'Dusting of railings',
        'Cleaning of light fixtures'
    ],
    'does_not_include' => [
        'Carpet cleaning',
        'Wall painting',
        'Window cleaning'
    ],
    'how_its_done' => [
        [
            'step' => 1,
            'title' => 'Sweeping',
            'description' => 'The staircase up to one floor are swept first'
        ],
        [
            'step' => 2,
            'title' => 'Mopping',
            'description' => 'After sweeping, the staircase is mopped with cleaning solution'
        ]
    ]
]);
```

---

## Frontend Usage - Service Detail Page

```javascript
// Get service details
GET /api/services/1
Authorization: Bearer YOUR_TOKEN

// Display on UI:
// 1. Show "Includes" section with green checkmarks
// 2. Show "Does not include" section with red X marks
// 3. Show "How it's done" section with steps
// 4. Show duration options with prices
// 5. "ADD" button calls POST /api/cart/add
```

---

## ADD Button Functionality

When user clicks "ADD" button on service detail page:

```javascript
// Frontend sends to cart API:
POST /api/cart/add
{
  "service_id": 1,
  "quantity": 1,
  "duration": 1,
  "price": 45
}

// Response:
{
  "success": true,
  "message": "Item added to cart",
  "data": {
    "id": 1,
    "service_id": 1,
    "quantity": 1,
    "duration": 1,
    "price": 45,
    "total_price": 45
  }
}
```

---

## Steps to Apply Changes

1. **Run migration** to add new columns:
   ```bash
   php artisan migrate
   ```

2. **Update existing services** via admin panel (when created) or manually:
   ```bash
   php artisan tinker
   ```

3. **Test API** returns new fields:
   ```bash
   curl -X GET http://localhost:8000/api/services/1 \
     -H "Authorization: Bearer YOUR_TOKEN"
   ```

4. **Frontend updates** to display new fields in service detail page

---

## Summary

✅ Added: `includes` (JSON)
✅ Added: `does_not_include` (JSON)
✅ Added: `how_its_done` (JSON)
✅ Updated: Service model
✅ Updated: ServiceController response
✅ Ready: For admin panel to manage

