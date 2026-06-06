# Electronic Service Provider API - Complete Testing Guide

## Base URL

```
http://127.0.0.1:8000/api
```

---

## Prerequisites

1. MySQL running with `electronic_service_provider` database
2. Run `php artisan migrate:fresh --force`
3. Run `php artisan key:generate`
4. Run `php artisan serve`

---

## Postman Environment Variables

| Variable | Initial Value |
|----------|---------------|
| `base_url` | `http://127.0.0.1:8000/api` |
| `token` | _(set after register/login)_ |
| `user_id` | _(set after register)_ |
| `admin_id` | _(set after admin register)_ |
| `technician_user_id` | _(set after tech register)_ |
| `address_id` | _(set after create address)_ |
| `category_id` | _(set after create category)_ |
| `service_id` | _(set after create service)_ |
| `technician_id` | _(set after create technician)_ |
| `booking_id` | _(set after create booking)_ |
| `payment_id` | _(set after create payment)_ |
| `coupon_id` | _(set after create coupon)_ |
| `review_id` | _(set after create review)_ |
| `notification_id` | _(set after load notifications)_ |
| `invoice_id` | _(set after generate invoice)_ |

---

## Testing Workflow Order

Follow this exact order to test all APIs end-to-end:

```
Phase 1: Authentication (register customer, admin, technician)
Phase 2: Addresses (create customer addresses)
Phase 3: Service Categories (admin creates categories)
Phase 4: Services (admin creates services)
Phase 5: Technicians (admin creates technicians)
Phase 6: Bookings (customer creates bookings)
Phase 7: Payments (record payments)
Phase 8: Coupons (admin creates, customer applies)
Phase 9: Reviews (customer reviews after completion)
Phase 10: Notifications (check notifications)
Phase 11: Invoices (generate invoices)
Phase 12: Favorites (toggle favorite services)
Phase 13: Dashboard (check role-based dashboards)
Phase 14: User Management (admin CRUD users)
Phase 15: File Upload (profile images, service images, documents)
Phase 16: Booking Cancellation (cancel with refund)
Phase 17: OTP Verification (send and verify OTP)
Phase 18: Notification Settings (admin enable/disable email/SMS)
Phase 19: Activity Logs (track admin actions)
Phase 20: Bulk Operations (bulk update/delete)
Phase 21: CSV Export (export data)
```

---

# PHASE 1: Authentication

---

## 1.1 POST /api/register - Register Customer

### Request
```
POST {{base_url}}/register
Content-Type: application/json
Accept: application/json
```

### Body
```json
{
    "full_name": "Rahul Sharma",
    "email": "rahul@example.com",
    "phone": "9876543210",
    "password": "password123",
    "password_confirmation": "password123"
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `full_name` | Required, string, max 150 |
| `email` | Nullable, string, email, max 150, unique |
| `phone` | Required, string, max 20, unique |
| `password` | Required, string, min 8, must match confirmation |

### Response (201)
```json
{
    "message": "User registered successfully",
    "user": {
        "id": 1,
        "full_name": "Rahul Sharma",
        "email": "rahul@example.com",
        "phone": "9876543210",
        "role": "customer",
        "created_at": "...",
        "updated_at": "..."
    },
    "token": "1|abcDEF..."
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    var d = pm.response.json();
    pm.environment.set("token", d.token);
    pm.environment.set("user_id", d.user.id);
}
pm.test("Status 201", () => pm.response.to.have.status(201));
pm.test("Has token", () => pm.expect(pm.response.json()).to.have.property("token"));
pm.test("Role is customer", () => pm.expect(pm.response.json().user.role).to.eql("customer"));
```

---

## 1.2 POST /api/register - Register Admin

### Body
```json
{
    "full_name": "Admin User",
    "email": "admin@example.com",
    "phone": "9876543211",
    "password": "password123",
    "password_confirmation": "password123"
}
```

> After registration, manually update the user role in MySQL:
> ```sql
> UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';
> ```

Then login to get admin token.

---

## 1.3 POST /api/register - Register Technician User

### Body
```json
{
    "full_name": "Tech Worker",
    "email": "tech@example.com",
    "phone": "9876543212",
    "password": "password123",
    "password_confirmation": "password123"
}
```

> After registration, manually update role:
> ```sql
> UPDATE users SET role = 'technician' WHERE email = 'tech@example.com';
> ```

---

## 1.4 POST /api/login - Login as Customer

### Request
```
POST {{base_url}}/login
Content-Type: application/json
Accept: application/json
```

### Body
```json
{
    "email": "rahul@example.com",
    "password": "password123"
}
```

### Response (200)
```json
{
    "message": "Login successful",
    "user": {
        "id": 1,
        "full_name": "Rahul Sharma",
        "email": "rahul@example.com",
        "phone": "9876543210",
        "role": "customer",
        "profile_image": null,
        "created_at": "...",
        "updated_at": "..."
    },
    "token": "2|xyzABC..."
}
```

### Postman Tests
```javascript
if (pm.response.code === 200) {
    var d = pm.response.json();
    pm.environment.set("token", d.token);
    pm.environment.set("user_id", d.user.id);
}
pm.test("Status 200", () => pm.response.to.have.status(200));
```

### Login by Phone
```json
{
    "phone": "9876543210",
    "password": "password123"
}
```

---

## 1.5 POST /api/login - Login as Admin

### Body
```json
{
    "email": "admin@example.com",
    "password": "password123"
}
```

### Postman Tests
```javascript
if (pm.response.code === 200) {
    var d = pm.response.json();
    pm.environment.set("admin_token", d.token);
    pm.environment.set("admin_id", d.user.id);
}
```

---

## 1.6 POST /api/login - Login as Technician

### Body
```json
{
    "email": "tech@example.com",
    "password": "password123"
}
```

### Postman Tests
```javascript
if (pm.response.code === 200) {
    var d = pm.response.json();
    pm.environment.set("tech_token", d.token);
    pm.environment.set("technician_user_id", d.user.id);
}
```

---

## 1.7 GET /api/profile - Get Profile

### Request
```
GET {{base_url}}/profile
Accept: application/json
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "id": 1,
    "full_name": "Rahul Sharma",
    "email": "rahul@example.com",
    "phone": "9876543210",
    "role": "customer",
    "profile_image": null,
    "is_active": true,
    "is_verified": false,
    "created_at": "...",
    "updated_at": "..."
}
```

---

## 1.8 PUT /api/profile - Update Profile

### Request
```
PUT {{base_url}}/profile
Content-Type: application/json
Accept: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "full_name": "Rahul Sharma Updated",
    "email": "rahul.new@example.com"
}
```

### Response (200)
```json
{
    "message": "Profile updated successfully",
    "user": { ... }
}
```

---

## 1.9 POST /api/logout - Logout

### Request
```
POST {{base_url}}/logout
Accept: application/json
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "message": "Logged out successfully"
}
```

---

# PHASE 2: Addresses

> Use customer token for all address operations.

---

## 2.1 POST /api/addresses - Create Address

### Request
```
POST {{base_url}}/addresses
Content-Type: application/json
Accept: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "label": "Home",
    "address_line1": "123 MG Road",
    "address_line2": "Near City Mall",
    "landmark": "Opposite Park",
    "city": "Mumbai",
    "state": "Maharashtra",
    "country": "India",
    "pincode": "400001",
    "latitude": 19.0760,
    "longitude": 72.8777,
    "is_default": true
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `address_line1` | Required, string, max 255 |
| `city` | Required, string, max 100 |
| `state` | Required, string, max 100 |
| `pincode` | Required, string, max 20 |
| `label` | Nullable, string, max 100 |
| `latitude` | Nullable, numeric |
| `longitude` | Nullable, numeric |

### Response (201)
```json
{
    "message": "Address created successfully",
    "address": {
        "id": 1,
        "user_id": 1,
        "label": "Home",
        "address_line1": "123 MG Road",
        ...
    }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("address_id", pm.response.json().address.id);
}
pm.test("Status 201", () => pm.response.to.have.status(201));
```

---

## 2.2 GET /api/addresses - List Addresses

### Request
```
GET {{base_url}}/addresses
Accept: application/json
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "data": [
        { "id": 1, "label": "Home", "city": "Mumbai", ... }
    ]
}
```

---

## 2.3 GET /api/addresses/{id} - Get Address

### Request
```
GET {{base_url}}/addresses/{{address_id}}
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "id": 1,
    "label": "Home",
    "address_line1": "123 MG Road",
    ...
}
```

---

## 2.4 PUT /api/addresses/{id} - Update Address

### Request
```
PUT {{base_url}}/addresses/{{address_id}}
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "label": "Office",
    "address_line1": "456 Business Park"
}
```

### Response (200)
```json
{
    "message": "Address updated successfully",
    "address": { ... }
}
```

---

## 2.5 DELETE /api/addresses/{id} - Delete Address

### Request
```
DELETE {{base_url}}/addresses/{{address_id}}
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "message": "Address deleted successfully"
}
```

---

# PHASE 3: Service Categories

> Use **admin token** for create/update/delete.

---

## 3.1 POST /api/service-categories - Create Category (Admin)

### Request
```
POST {{base_url}}/service-categories
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "name": "Home Cleaning",
    "slug": "home-cleaning",
    "description": "Professional home cleaning services",
    "icon": "cleaning-icon.png",
    "banner_image": "cleaning-banner.jpg",
    "is_active": true
}
```

### Response (201)
```json
{
    "message": "Category created successfully",
    "category": {
        "id": 1,
        "name": "Home Cleaning",
        "slug": "home-cleaning",
        ...
    }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("category_id", pm.response.json().category.id);
}
```

---

## 3.2 GET /api/service-categories - List Categories

### Request
```
GET {{base_url}}/service-categories
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "data": [
        {
            "id": 1,
            "name": "Home Cleaning",
            "services_count": 5,
            ...
        }
    ]
}
```

---

## 3.3 GET /api/service-categories/{id} - Get Category

### Request
```
GET {{base_url}}/service-categories/{{category_id}}
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "id": 1,
    "name": "Home Cleaning",
    "services": [ ... ]
}
```

---

## 3.4 PUT /api/service-categories/{id} - Update Category (Admin)

### Request
```
PUT {{base_url}}/service-categories/{{category_id}}
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "name": "Premium Home Cleaning",
    "description": "Updated description"
}
```

---

## 3.5 DELETE /api/service-categories/{id} - Delete Category (Admin)

### Request
```
DELETE {{base_url}}/service-categories/{{category_id}}
Authorization: Bearer {{admin_token}}
```

---

# PHASE 4: Services

> Use **admin token** for create/update/delete.

---

## 4.1 POST /api/services - Create Service (Admin)

### Request
```
POST {{base_url}}/services
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "category_id": 1,
    "service_name": "2BHK Deep Cleaning",
    "slug": "2bhk-deep-cleaning",
    "short_description": "Complete deep cleaning for 2BHK",
    "description": "Includes kitchen, bathroom, bedroom and living room deep cleaning with eco-friendly products.",
    "base_price": 1499.00,
    "estimated_duration_minutes": 180,
    "thumbnail_image": "2bhk-cleaning.jpg",
    "is_featured": true,
    "is_active": true
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `category_id` | Required, exists:service_categories |
| `service_name` | Required, string, max 200 |
| `slug` | Required, string, max 200, unique |
| `base_price` | Required, numeric, min:0 |
| `description` | Nullable, string |

### Response (201)
```json
{
    "message": "Service created successfully",
    "service": { "id": 1, ... }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("service_id", pm.response.json().service.id);
}
```

---

## 4.2 GET /api/services - List Services

### Request
```
GET {{base_url}}/services
Authorization: Bearer {{token}}
```

### Query Parameters
| Param | Example | Description |
|-------|---------|-------------|
| `category_id` | `?category_id=1` | Filter by category |
| `search` | `?search=cleaning` | Search by name |
| `per_page` | `?per_page=10` | Items per page |

---

## 4.3 GET /api/services/featured - Featured Services

### Request
```
GET {{base_url}}/services/featured
Authorization: Bearer {{token}}
```

---

## 4.4 GET /api/services/{id} - Get Service

### Request
```
GET {{base_url}}/services/{{service_id}}
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "id": 1,
    "service_name": "2BHK Deep Cleaning",
    "base_price": "1499.00",
    "category": { "id": 1, "name": "Home Cleaning" },
    "images": [ ... ]
}
```

---

## 4.5 PUT /api/services/{id} - Update Service (Admin)

### Request
```
PUT {{base_url}}/services/{{service_id}}
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "base_price": 1799.00,
    "is_featured": true
}
```

---

## 4.6 DELETE /api/services/{id} - Delete Service (Admin)

### Request
```
DELETE {{base_url}}/services/{{service_id}}
Authorization: Bearer {{admin_token}}
```

---

# PHASE 5: Technicians

> Use **admin token** for create/update/delete.

---

## 5.1 POST /api/technicians - Create Technician (Admin)

### Request
```
POST {{base_url}}/technicians
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "user_id": 3,
    "employee_code": "TECH-001",
    "experience_years": 5,
    "specialization": "Home Cleaning, Plumbing",
    "aadhaar_number": "1234-5678-9012",
    "is_available": true
}
```

### Response (201)
```json
{
    "message": "Technician created successfully",
    "technician": { "id": 1, ... }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("technician_id", pm.response.json().technician.id);
}
```

---

## 5.2 GET /api/technicians - List Technicians

### Request
```
GET {{base_url}}/technicians
Authorization: Bearer {{token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `specialization` | Filter by specialization |
| `available` | Filter by availability |

---

## 5.3 GET /api/technicians/{id} - Get Technician

### Request
```
GET {{base_url}}/technicians/{{technician_id}}
Authorization: Bearer {{token}}
```

---

## 5.4 PUT /api/technicians/{id} - Update Technician (Admin)

### Body
```json
{
    "experience_years": 6,
    "is_available": true
}
```

---

## 5.5 DELETE /api/technicians/{id} - Delete Technician (Admin)

---

## 5.6 PUT /api/technicians/{id}/profile - Technician Updates Own Profile

### Request
```
PUT {{base_url}}/technicians/{{technician_id}}/profile
Content-Type: application/json
Authorization: Bearer {{tech_token}}
```

### Body
```json
{
    "specialization": "Home Cleaning, Plumbing, Electrical",
    "is_available": true
}
```

---

# PHASE 6: Bookings

> Use **customer token**.

---

## 6.1 POST /api/bookings - Create Booking

### Request
```
POST {{base_url}}/bookings
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "address_id": 1,
    "booking_date": "2026-06-01",
    "booking_time_slot": "10:00 AM - 12:00 PM",
    "special_instructions": "Please bring eco-friendly products",
    "items": [
        {
            "service_id": 1,
            "quantity": 1
        }
    ]
}
```

### Response (201)
```json
{
    "message": "Booking created successfully",
    "booking": {
        "id": 1,
        "booking_number": "BK-1748444400",
        "booking_date": "2026-06-01",
        "subtotal": 1499.00,
        "tax_amount": 269.82,
        "total_amount": 1768.82,
        "booking_status": "pending",
        "payment_status": "pending",
        "items": [ ... ]
    }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("booking_id", pm.response.json().booking.id);
}
```

---

## 6.2 GET /api/bookings - List Bookings

### Request
```
GET {{base_url}}/bookings
Authorization: Bearer {{token}}
```

- **Customer**: sees own bookings
- **Admin**: sees all bookings
- **Technician**: sees assigned bookings

---

## 6.3 GET /api/bookings/{id} - Get Booking

### Request
```
GET {{base_url}}/bookings/{{booking_id}}
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "id": 1,
    "booking_number": "BK-1748444400",
    "customer": { ... },
    "address": { ... },
    "items": [ ... ],
    "payments": [ ... ],
    "technician_assignments": [ ... ]
}
```

---

## 6.4 PUT /api/bookings/{id}/status - Update Status

### Request (Admin)
```
PUT {{base_url}}/bookings/{{booking_id}}/status
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "booking_status": "confirmed"
}
```

### Valid Status Flow
```
pending → confirmed → technician_assigned → in_progress → completed
                                                                ↓
                                        cancelled ← any status before completed
```

### Postman Tests
```javascript
pm.test("Status updated", () => {
    if (pm.response.code === 200) {
        pm.expect(pm.response.json().message).to.include("updated");
    }
});
```

---

## 6.5 POST /api/bookings/{id}/assign-technician (Admin)

### Request
```
POST {{base_url}}/bookings/{{booking_id}}/assign-technician
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "technician_id": 1,
    "notes": "Available at scheduled time"
}
```

---

# PHASE 7: Payments

---

## 7.1 POST /api/bookings/{bookingId}/payments - Record Payment

### Request
```
POST {{base_url}}/bookings/{{booking_id}}/payments
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "payment_method": "upi",
    "transaction_id": "UPI-TXN-12345",
    "gateway_name": "PhonePe",
    "amount": 1768.82,
    "payment_status": "success",
    "paid_at": "2026-05-28T10:00:00"
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `payment_method` | Required, in: cash, upi, card, net_banking, wallet |
| `amount` | Required, numeric, min:0 |
| `payment_status` | Required, in: pending, success, failed, refunded |

### Response (201)
```json
{
    "message": "Payment recorded successfully",
    "payment": { "id": 1, ... }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("payment_id", pm.response.json().payment.id);
}
```

---

## 7.2 GET /api/bookings/{bookingId}/payments - List Payments

### Request
```
GET {{base_url}}/bookings/{{booking_id}}/payments
Authorization: Bearer {{token}}
```

---

## 7.3 GET /api/payments/{id} - Get Payment

### Request
```
GET {{base_url}}/payments/{{payment_id}}
Authorization: Bearer {{token}}
```

---

# PHASE 8: Coupons

> Use **admin token** for CRUD.

---

## 8.1 POST /api/coupons - Create Coupon (Admin)

### Request
```
POST {{base_url}}/coupons
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "code": "SUMMER20",
    "description": "20% off on all services",
    "discount_type": "percentage",
    "discount_value": 20.00,
    "minimum_order_amount": 500.00,
    "max_discount_amount": 500.00,
    "usage_limit": 100,
    "starts_at": "2026-05-01 00:00:00",
    "expires_at": "2026-08-31 23:59:59",
    "is_active": true
}
```

### Response (201)
```json
{
    "message": "Coupon created successfully",
    "coupon": { "id": 1, "code": "SUMMER20", ... }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("coupon_id", pm.response.json().coupon.id);
}
```

---

## 8.2 POST /api/coupons/apply - Apply Coupon

### Request
```
POST {{base_url}}/coupons/apply
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "booking_id":"1",
    "code": "SUMMER20",
    "order_amount": 1499.00
}
```

### Response (200)
```json
{
    "message": "Coupon applied successfully",
    "data": {
        "coupon_id": 1,
        "code": "SUMMER20",
        "discount_type": "percentage",
        "discount_value": "20.00",
        "discount_amount": 359.8,
        "subtotal": "1799.00",
        "total_after_discount": 1439.2
    }
}
```

### Response (422 - Invalid)
```json
{
    "message": "Invalid coupon code.",
    "valid": false
}
```

---

## 8.3 GET /api/coupons - List Coupons (Admin)

---

## 8.4 PUT /api/coupons/{id} - Update Coupon (Admin)

---

## 8.5 DELETE /api/coupons/{id} - Delete Coupon (Admin)

---

# PHASE 9: Reviews

> Customer can only review completed bookings. One review per booking.

---

## 9.1 POST /api/reviews - Create Review

### Request
```
POST {{base_url}}/reviews
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "booking_id": 1,
    "technician_id": 1,
    "rating": 5,
    "review": "Excellent service! Very professional and thorough."
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `booking_id` | Required, exists:bookings, unique in reviews |
| `rating` | Required, integer, between 1 and 5 |
| `review` | Nullable, string |
| `technician_id` | Nullable, exists:technicians |

### Response (201)
```json
{
    "message": "Review submitted successfully",
    "review": { "id": 1, ... }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("review_id", pm.response.json().review.id);
}
```

---

## 9.2 GET /api/reviews - List Reviews

### Query Parameters
| Param | Description |
|-------|-------------|
| `service_id` | Reviews for a service's bookings |
| `technician_id` | Reviews for a technician |

---

## 9.3 GET /api/reviews/{id} - Get Review

---

# PHASE 10: Notifications

---

## 10.1 GET /api/notifications - List Notifications

### Request
```
GET {{base_url}}/notifications
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "data": [ ... ],
    "unread_count": 3
}
```

### Postman Tests
```javascript
if (pm.response.code === 200) {
    var data = pm.response.json().data;
    if (data.length > 0) {
        pm.environment.set("notification_id", data[0].id);
    }
}
```

---

## 10.2 PUT /api/notifications/{id}/read - Mark Read

---

## 10.3 PUT /api/notifications/read-all - Mark All Read

---

## 10.4 DELETE /api/notifications/{id} - Delete Notification

---

# PHASE 11: Invoices

---

## 11.1 POST /api/bookings/{bookingId}/invoice - Generate Invoice

### Request
```
POST {{base_url}}/bookings/{{booking_id}}/invoice
Authorization: Bearer {{admin_token}}
```

### Response (201)
```json
{
    "message": "Invoice generated successfully",
    "invoice": {
        "id": 1,
        "booking_id": 1,
        "invoice_number": "INV-1748444400",
        "invoice_pdf_url": null,
        "generated_at": "..."
    }
}
```

### Postman Tests
```javascript
if (pm.response.code === 201) {
    pm.environment.set("invoice_id", pm.response.json().invoice.id);
}
```

---

## 11.2 GET /api/invoices/{id} - Get Invoice

### Request
```
GET {{base_url}}/invoices/{{invoice_id}}
Authorization: Bearer {{token}}
```

---

# PHASE 12: Favorites

---

## 12.1 POST /api/favorites/{serviceId}/toggle - Toggle Favorite

### Request
```
POST {{base_url}}/favorites/{{service_id}}/toggle
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "message": "Added to favorites",
    "is_favorited": true
}
```

### Toggle again
```json
{
    "message": "Removed from favorites",
    "is_favorited": false
}
```

---

## 12.2 GET /api/favorites - List Favorites

### Request
```
GET {{base_url}}/favorites
Authorization: Bearer {{token}}
```

---

## 12.3 GET /api/favorites/{serviceId}/check - Check Favorite

### Request
```
GET {{base_url}}/favorites/{{service_id}}/check
Authorization: Bearer {{token}}
```

### Response
```json
{
    "is_favorited": true
}
```

---

# PHASE 13: Dashboard

---

## 13.1 GET /api/dashboard - Get Dashboard Stats

### Customer Dashboard
```
GET {{base_url}}/dashboard
Authorization: Bearer {{token}}
```
```json
{
    "role": "customer",
    "total_bookings": 5,
    "pending_bookings": 2,
    "completed_bookings": 3,
    "total_spent": 8844.10
}
```

### Admin Dashboard
```
GET {{base_url}}/dashboard
Authorization: Bearer {{admin_token}}
```
```json
{
    "role": "admin",
    "total_users": 10,
    "total_technicians": 3,
    "total_bookings": 25,
    "total_revenue": 45000.00,
    "pending_bookings": 5,
    "completed_bookings": 18
}
```

### Technician Dashboard
```
GET {{base_url}}/dashboard
Authorization: Bearer {{tech_token}}
```
```json
{
    "role": "technician",
    "assigned_jobs": 3,
    "completed_jobs": 10,
    "pending_jobs": 2,
    "rating": 4.50
}
```

---

# PHASE 14: User Management (Admin)

---

## 14.1 GET /api/users - List Users (Admin)

### Request
```
GET {{base_url}}/users
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `search` | Search by name, email, phone |
| `role` | Filter by role (customer, admin, technician) |
| `page` | Pagination page |

---

## 14.2 GET /api/users/{id} - Get User (Admin)

---

## 14.3 PUT /api/users/{id} - Update User (Admin)

### Body
```json
{
    "full_name": "Updated Name",
    "is_active": false
}
```

---

## 14.4 DELETE /api/users/{id} - Delete User (Admin)

---

# PHASE 15: File Upload

---

## 15.1 POST /api/upload/profile-image - Upload Profile Image

### Request
```
POST {{base_url}}/upload/profile-image
Authorization: Bearer {{token}}
Content-Type: multipart/form-data
```

### Body (form-data)
| Key | Type | Value |
|-----|------|-------|
| `image` | File | Select image file (jpg, png, webp - max 5MB) |

### Response (200)
```json
{
    "message": "Profile image uploaded successfully",
    "profile_image": "http://127.0.0.1:8000/storage/uploads/profiles/profile_1_1234567890.jpg"
}
```

---

## 15.2 POST /api/upload/service-image/{serviceId} - Upload Service Image (Admin)

### Request
```
POST {{base_url}}/upload/service-image/1
Authorization: Bearer {{admin_token}}
Content-Type: multipart/form-data
```

### Body (form-data)
| Key | Type | Value |
|-----|------|-------|
| `image` | File | Select image file (jpg, png, webp - max 5MB) |
| `is_primary` | Boolean | true or false |

### Response (201)
```json
{
    "message": "Service image uploaded successfully",
    "data": {
        "id": 1,
        "service_id": 1,
        "image_url": "http://127.0.0.1:8000/storage/uploads/services/service_1_1234567890.jpg",
        "is_primary": true
    }
}
```

---

## 15.3 POST /api/upload/technician-doc/{technicianId} - Upload Technician Document

### Request
```
POST {{base_url}}/upload/technician-doc/1
Authorization: Bearer {{admin_token}}
Content-Type: multipart/form-data
```

### Body (form-data)
| Key | Type | Value |
|-----|------|-------|
| `document` | File | Select document (jpg, png, pdf - max 10MB) |
| `document_type` | String | aadhaar, pan, license, or certificate |

### Response (201)
```json
{
    "message": "Document uploaded successfully",
    "data": {
        "id": 1,
        "technician_id": 1,
        "document_type": "aadhaar",
        "document_url": "http://127.0.0.1:8000/storage/uploads/technicians/tech_doc_1_aadhaar_1234567890.jpg",
        "verification_status": "pending"
    }
}
```

---

## 15.4 DELETE /api/upload/{type}/{id} - Delete Uploaded File

### Request
```
DELETE {{base_url}}/upload/profile/1
Authorization: Bearer {{token}}
```

### Response (200)
```json
{
    "message": "File deleted successfully"
}
```

---

# PHASE 16: Booking Cancellation

---

## 16.1 POST /api/bookings/{id}/cancel - Cancel Booking

### Request
```
POST {{base_url}}/bookings/1/cancel
Content-Type: application/json
Authorization: Bearer {{token}}
```

### Body
```json
{
    "cancelled_reason": "Change of plans"
}
```

### Validation Rules
| Field | Rules |
|-------|-------|
| `cancelled_reason` | Required, string, max 500 |

### Response (200)
```json
{
    "message": "Booking cancelled successfully. Refund has been initiated.",
    "data": {
        "id": 1,
        "booking_number": "BK-123",
        "booking_status": "cancelled",
        "payment_status": "refunded",
        "cancelled_reason": "Change of plans"
    },
    "refund_initiated": true
}
```

### Cancellation Rules
- Only customers can cancel their own bookings
- Cannot cancel `completed`, `cancelled`, or `refunded` bookings
- Customers cannot cancel if status is `in_progress`
- Must provide cancellation reason
- If paid, refund payment record is created automatically

---

# PHASE 17: OTP Verification

---

## 17.1 POST /api/send-otp - Send OTP

### Request
```
POST {{base_url}}/send-otp
Content-Type: application/json
```

### Body
```json
{
    "phone": "9876543210"
}
```

### Response (200)
```json
{
    "success": true,
    "message": "OTP sent successfully",
    "expires_in": 600
}
```

---

## 17.2 POST /api/verify-otp - Verify OTP

### Request
```
POST {{base_url}}/verify-otp
Content-Type: application/json
```

### Body
```json
{
    "phone": "9876543210",
    "otp": "123456"
}
```

### Response (200)
```json
{
    "success": true,
    "message": "Phone verified successfully"
}
```

### Response (422)
```json
{
    "success": false,
    "message": "Invalid OTP. 2 attempts remaining."
}
```

---

# PHASE 18: Notification Settings (Admin)

---

## 18.1 GET /api/notification-settings - Get All Settings

### Request
```
GET {{base_url}}/notification-settings
Authorization: Bearer {{admin_token}}
```

### Response (200)
```json
{
    "data": [
        {
            "id": 1,
            "key": "booking_created",
            "label": "Booking Created",
            "email_enabled": true,
            "sms_enabled": true,
            "description": "Notify when a new booking is created"
        },
        ...
    ]
}
```

---

## 18.2 PUT /api/notification-settings/{id} - Update Single Setting

### Request
```
PUT {{base_url}}/notification-settings/1
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "email_enabled": false,
    "sms_enabled": true
}
```

### Response (200)
```json
{
    "message": "Notification setting updated successfully",
    "data": {
        "id": 1,
        "key": "booking_created",
        "label": "Booking Created",
        "email_enabled": false,
        "sms_enabled": true
    }
}
```

---

## 18.3 PUT /api/notification-settings-bulk - Bulk Update Settings

### Request
```
PUT {{base_url}}/notification-settings-bulk
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "settings": [
        {"key": "booking_created", "email_enabled": true, "sms_enabled": false},
        {"key": "payment_received", "email_enabled": true, "sms_enabled": true}
    ]
}
```

### Response (200)
```json
{
    "message": "Notification settings updated successfully",
    "data": [...]
}
```

---

## 18.4 GET /api/notification-settings/{key} - Get Setting by Key

### Request
```
GET {{base_url}}/notification-settings/booking_created
Authorization: Bearer {{admin_token}}
```

### Response (200)
```json
{
    "data": {
        "id": 1,
        "key": "booking_created",
        "label": "Booking Created",
        "email_enabled": true,
        "sms_enabled": true
    }
}
```

---

# PHASE 19: Send SMS (Admin)

---

## 19.1 POST /api/send-sms - Send Custom SMS

### Request
```
POST {{base_url}}/send-sms
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "phone": "9876543210",
    "message": "Your booking has been confirmed. Thank you!"
}
```

### Response (200)
```json
{
    "message": "SMS sent successfully"
}
```

---

# PHASE 20: Activity Logs (Admin)

---

## 20.1 GET /api/activity-logs - List Activity Logs

### Request
```
GET {{base_url}}/activity-logs
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `admin_id` | Filter by admin |
| `module_name` | Filter by module |
| `action` | Filter by action |
| `date_from` | Start date |
| `date_to` | End date |

### Response (200)
```json
{
    "data": [
        {
            "id": 1,
            "admin": {"id": 1, "name": "Admin"},
            "action": "created",
            "module_name": "coupons",
            "record_id": 5,
            "description": "Created coupon SAVE20",
            "ip_address": "192.168.1.1",
            "created_at": "2026-05-28 10:00:00"
        }
    ]
}
```

---

## 20.2 GET /api/activity-logs/{id} - Get Log Details

### Request
```
GET {{base_url}}/activity-logs/1
Authorization: Bearer {{admin_token}}
```

---

## 20.3 GET /api/activity-logs/module/{module} - Get Logs by Module

### Request
```
GET {{base_url}}/activity-logs/module/services
Authorization: Bearer {{admin_token}}
```

---

# PHASE 21: Bulk Operations (Admin)

---

## 21.1 POST /api/bulk/services/update - Bulk Update Services

### Request
```
POST {{base_url}}/bulk/services/update
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "ids": [1, 2, 3],
    "data": {
        "is_active": true,
        "is_featured": false
    }
}
```

### Response (200)
```json
{
    "message": "3 services updated successfully",
    "count": 3
}
```

---

## 21.2 POST /api/bulk/services/delete - Bulk Delete Services

### Request
```
POST {{base_url}}/bulk/services/delete
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "ids": [1, 2, 3]
}
```

### Response (200)
```json
{
    "message": "3 services deleted successfully",
    "count": 3
}
```

---

## 21.3 POST /api/bulk/bookings/update - Bulk Update Bookings

### Request
```
POST {{base_url}}/bulk/bookings/update
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "ids": [1, 2, 3],
    "booking_status": "confirmed"
}
```

### Response (200)
```json
{
    "message": "3 bookings updated successfully",
    "count": 3
}
```

---

## 21.4 POST /api/bulk/users/update - Bulk Update Users

### Request
```
POST {{base_url}}/bulk/users/update
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "ids": [1, 2, 3],
    "is_active": false
}
```

### Response (200)
```json
{
    "message": "3 users updated successfully",
    "count": 3
}
```

---

## 21.5 POST /api/bulk/users/delete - Bulk Delete Users

### Request
```
POST {{base_url}}/bulk/users/delete
Content-Type: application/json
Authorization: Bearer {{admin_token}}
```

### Body
```json
{
    "ids": [1, 2, 3]
}
```

### Response (200)
```json
{
    "message": "3 users deleted successfully",
    "count": 3
}
```

---

# PHASE 22: CSV Export (Admin)

---

## 22.1 GET /api/export/users - Export Users

### Request
```
GET {{base_url}}/export/users
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `role` | Filter by role |
| `is_active` | Filter by status |
| `date_from` | Start date |
| `date_to` | End date |
| `search` | Search name/email |

### Response: CSV file download

---

## 22.2 GET /api/export/bookings - Export Bookings

### Request
```
GET {{base_url}}/export/bookings
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `booking_status` | Filter by status |
| `payment_status` | Filter by payment |
| `date_from` | Start date |
| `date_to` | End date |

### Response: CSV file download

---

## 22.3 GET /api/export/services - Export Services

### Request
```
GET {{base_url}}/export/services
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `is_active` | Filter by status |
| `category_id` | Filter by category |
| `search` | Search name |

### Response: CSV file download

---

## 22.4 GET /api/export/payments - Export Payments

### Request
```
GET {{base_url}}/export/payments
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `payment_status` | Filter by status |
| `payment_method` | Filter by method |
| `date_from` | Start date |
| `date_to` | End date |

### Response: CSV file download

---

## 22.5 GET /api/export/reviews - Export Reviews

### Request
```
GET {{base_url}}/export/reviews
Authorization: Bearer {{admin_token}}
```

### Query Parameters
| Param | Description |
|-------|-------------|
| `rating` | Filter by rating |
| `technician_id` | Filter by technician |
| `date_from` | Start date |
| `date_to` | End date |

### Response: CSV file download

---

# Error Testing Scenarios

---

## E1. Missing Auth Token
**Request:** Any protected endpoint without Authorization header
**Expected:** `401 Unauthenticated`

## E2. Invalid Token
**Request:** `Authorization: Bearer invalid_token`
**Expected:** `401 Unauthenticated`

## E3. Non-Admin Accessing Admin Endpoint
**Request:** Customer token on `GET /api/users`
**Expected:** `403 Forbidden`

## E4. Duplicate Email Registration
**Request:** Register with existing email
**Expected:** `422 The email has already been taken`

## E5. Duplicate Phone Registration
**Request:** Register with existing phone
**Expected:** `422 The phone has already been taken`

## E6. Short Password
**Request:** Register with 6-char password
**Expected:** `422 The password must be at least 8 characters`

## E7. Password Mismatch
**Request:** Different password and confirmation
**Expected:** `422 The password confirmation does not match`

## E8. Invalid Booking Status Transition
**Request:** Jump from `pending` to `completed`
**Expected:** `422 Invalid status transition`

## E9. Duplicate Review
**Request:** Review same booking twice
**Expected:** `422 You have already reviewed this booking`

## E10. Review Non-Completed Booking
**Request:** Review a pending booking
**Expected:** `422 You can only review completed bookings`

## E11. Expired Coupon
**Request:** Apply coupon past expires_at
**Expected:** `422 Coupon has expired`

## E12. Coupon Below Minimum Order
**Request:** Apply coupon with order < minimum_order_amount
**Expected:** `422 Minimum order amount not met`

## E13. Coupon Usage Limit Exceeded
**Request:** Apply coupon after usage_limit reached
**Expected:** `422 Coupon usage limit reached`

## E14. Booking Non-Existent Service
**Request:** Create booking with service_id that doesn't exist
**Expected:** `422 The selected service id is invalid`

## E15. Access Other User's Address
**Request:** User A trying to access User B's address
**Expected:** `404 Not Found` or `403 Forbidden`

---

# Quick Reference - All Endpoints

| # | Method | Endpoint | Auth | Phase |
|---|--------|----------|------|-------|
| 1 | POST | /api/register | No | 1 |
| 2 | POST | /api/login | No | 1 |
| 3 | POST | /api/logout | Yes | 1 |
| 4 | GET | /api/profile | Yes | 1 |
| 5 | PUT | /api/profile | Yes | 1 |
| 6 | POST | /api/send-otp | No | 17 |
| 7 | POST | /api/verify-otp | No | 17 |
| 8 | POST | /api/send-sms | Admin | 19 |
| 9 | POST | /api/addresses | Yes | 2 |
| 10 | GET | /api/addresses | Yes | 2 |
| 11 | GET | /api/addresses/{id} | Yes | 2 |
| 12 | PUT | /api/addresses/{id} | Yes | 2 |
| 13 | DELETE | /api/addresses/{id} | Yes | 2 |
| 14 | POST | /api/service-categories | Admin | 3 |
| 15 | GET | /api/service-categories | Yes | 3 |
| 16 | GET | /api/service-categories/{id} | Yes | 3 |
| 17 | PUT | /api/service-categories/{id} | Admin | 3 |
| 18 | DELETE | /api/service-categories/{id} | Admin | 3 |
| 19 | POST | /api/services | Admin | 4 |
| 20 | GET | /api/services | Yes | 4 |
| 21 | GET | /api/services/featured | Yes | 4 |
| 22 | GET | /api/services/{id} | Yes | 4 |
| 23 | PUT | /api/services/{id} | Admin | 4 |
| 24 | DELETE | /api/services/{id} | Admin | 4 |
| 25 | POST | /api/technicians | Admin | 5 |
| 26 | GET | /api/technicians | Yes | 5 |
| 27 | GET | /api/technicians/{id} | Yes | 5 |
| 28 | PUT | /api/technicians/{id} | Admin | 5 |
| 29 | DELETE | /api/technicians/{id} | Admin | 5 |
| 30 | PUT | /api/technicians/{id}/profile | Tech | 5 |
| 31 | POST | /api/bookings | Yes | 6 |
| 32 | GET | /api/bookings | Yes | 6 |
| 33 | GET | /api/bookings/{id} | Yes | 6 |
| 34 | PUT | /api/bookings/{id}/status | Admin | 6 |
| 35 | POST | /api/bookings/{id}/assign-technician | Admin | 6 |
| 36 | POST | /api/bookings/{id}/cancel | Yes | 16 |
| 37 | POST | /api/bookings/{bookingId}/payments | Yes | 7 |
| 38 | GET | /api/bookings/{bookingId}/payments | Yes | 7 |
| 39 | GET | /api/payments/{id} | Yes | 7 |
| 40 | POST | /api/coupons | Admin | 8 |
| 41 | GET | /api/coupons | Admin | 8 |
| 42 | GET | /api/coupons/{id} | Admin | 8 |
| 43 | PUT | /api/coupons/{id} | Admin | 8 |
| 44 | DELETE | /api/coupons/{id} | Admin | 8 |
| 45 | POST | /api/coupons/apply | Yes | 8 |
| 46 | POST | /api/reviews | Yes | 9 |
| 47 | GET | /api/reviews | Yes | 9 |
| 48 | GET | /api/reviews/{id} | Yes | 9 |
| 49 | GET | /api/notifications | Yes | 10 |
| 50 | PUT | /api/notifications/{id}/read | Yes | 10 |
| 51 | PUT | /api/notifications/read-all | Yes | 10 |
| 52 | DELETE | /api/notifications/{id} | Yes | 10 |
| 53 | GET | /api/notification-settings | Admin | 18 |
| 54 | PUT | /api/notification-settings/{id} | Admin | 18 |
| 55 | PUT | /api/notification-settings-bulk | Admin | 18 |
| 56 | GET | /api/notification-settings/{key} | Admin | 18 |
| 57 | POST | /api/bookings/{bookingId}/invoice | Admin | 11 |
| 58 | GET | /api/invoices/{id} | Yes | 11 |
| 59 | POST | /api/favorites/{serviceId}/toggle | Yes | 12 |
| 60 | GET | /api/favorites | Yes | 12 |
| 61 | GET | /api/favorites/{serviceId}/check | Yes | 12 |
| 62 | GET | /api/dashboard | Yes | 13 |
| 63 | GET | /api/users | Admin | 14 |
| 64 | GET | /api/users/{id} | Admin | 14 |
| 65 | PUT | /api/users/{id} | Admin | 14 |
| 66 | DELETE | /api/users/{id} | Admin | 14 |
| 67 | POST | /api/upload/profile-image | Yes | 15 |
| 68 | POST | /api/upload/service-image/{serviceId} | Admin | 15 |
| 69 | POST | /api/upload/technician-doc/{technicianId} | Admin | 15 |
| 70 | DELETE | /api/upload/{type}/{id} | Yes | 15 |
| 71 | GET | /api/activity-logs | Admin | 20 |
| 72 | GET | /api/activity-logs/{id} | Admin | 20 |
| 73 | GET | /api/activity-logs/module/{module} | Admin | 20 |
| 74 | POST | /api/bulk/services/update | Admin | 21 |
| 75 | POST | /api/bulk/services/delete | Admin | 21 |
| 76 | POST | /api/bulk/bookings/update | Admin | 21 |
| 77 | POST | /api/bulk/users/update | Admin | 21 |
| 78 | POST | /api/bulk/users/delete | Admin | 21 |
| 79 | GET | /api/export/users | Admin | 22 |
| 80 | GET | /api/export/bookings | Admin | 22 |
| 81 | GET | /api/export/services | Admin | 22 |
| 82 | GET | /api/export/payments | Admin | 22 |
| 83 | GET | /api/export/reviews | Admin | 22 |

---

## Summary

| Phase | Module | Endpoints |
|-------|--------|-----------|
| 1 | Authentication | 8 |
| 2 | Addresses | 5 |
| 3 | Service Categories | 5 |
| 4 | Services | 6 |
| 5 | Technicians | 6 |
| 6 | Bookings | 6 |
| 7 | Payments | 3 |
| 8 | Coupons | 6 |
| 9 | Reviews | 3 |
| 10 | Notifications | 4 |
| 11 | Invoices | 2 |
| 12 | Favorites | 3 |
| 13 | Dashboard | 1 |
| 14 | User Management | 4 |
| 15 | File Upload | 4 |
| 16 | Booking Cancellation | 1 |
| 17 | OTP Verification | 2 |
| 18 | Notification Settings | 4 |
| 19 | Send SMS | 1 |
| 20 | Activity Logs | 3 |
| 21 | Bulk Operations | 5 |
| 22 | Export | 5 |
| **Total** | | **83** |
| 63 | POST | /api/logout | Yes | 1 |

---

# cURL Quick Reference

### Register
```bash
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"full_name":"Rahul","email":"rahul@test.com","phone":"9876543210","password":"password123","password_confirmation":"password123"}'
```

### Login
```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"rahul@test.com","password":"password123"}'
```

### Authenticated Request
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Create Booking
```bash
curl -X POST http://127.0.0.1:8000/api/bookings \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN" \
  -d '{"address_id":1,"booking_date":"2026-06-01","booking_time_slot":"10:00-12:00","items":[{"service_id":1,"quantity":1}]}'
```

### Apply Coupon
```bash
curl -X POST http://127.0.0.1:8000/api/coupons/apply \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer TOKEN" \
  -d '{"code":"SUMMER20","order_amount":1499}'
```
