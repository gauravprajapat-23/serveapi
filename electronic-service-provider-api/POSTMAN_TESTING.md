# Electronic Service Provider API - Postman Testing Document

## Base URL

```
http://127.0.0.1:8000/api
```

---

## Prerequisites

1. Ensure MySQL is running and `electronic_service_provider` database exists
2. Run database migrations:
   ```bash
   php artisan migrate:fresh --force
   ```
3. Generate application key:
   ```bash
   php artisan key:generate
   ```
4. Start the development server:
   ```bash
   php artisan serve
   ```

---

## Postman Collection Setup

### Environment Variables

Create a Postman environment with the following variables:

| Variable | Initial Value | Description |
|----------|---------------|-------------|
| `base_url` | `http://127.0.0.1:8000/api` | API base URL |
| `auth_token` | `` | Token received after register or login |
| `user_id` | `` | User ID from register or profile response |

---

## API Endpoints Summary

| Method | URL | Auth | Description |
|--------|-----|------|-------------|
| `POST` | `/api/register` | No | Register new user + get token |
| `POST` | `/api/login` | No | Login + get token |
| `POST` | `/api/logout` | Yes | Revoke current token |
| `GET` | `/api/profile` | Yes | Get authenticated user profile |
| `GET` | `/api/user` | Yes | Get authenticated user (alias) |
| `POST` | `/api/users` | Yes | Create a user |
| `GET` | `/api/users/{id}` | Yes | Get user by ID |
| `PUT` | `/api/users/{id}` | Yes | Update user |
| `DELETE` | `/api/users/{id}` | Yes | Delete user |

---

## 1. POST /api/register - Register New User

**Description:** Create a new user account and return an authentication token.

### Request

- **Method:** `POST`
- **URL:** `{{base_url}}/register`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Content-Type | application/json |
  | Accept | application/json |

### Request Body (raw JSON)

```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

### Validation Rules

| Field | Rules |
|-------|-------|
| `name` | Required, string, max 255 characters |
| `email` | Required, string, valid email format, max 255 characters, unique in users table |
| `password` | Required, string, min 8 characters, must match `password_confirmation` |

### Expected Responses

**201 Created:**
```json
{
    "message": "User registered successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "created_at": "2026-05-28T10:00:00.000000Z",
        "updated_at": "2026-05-28T10:00:00.000000Z"
    },
    "token": "1|abcDEFghiJKLmnoPQRstUVwxYZ..."
}
```

**422 Validation Error:**
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

### Postman Tests (Scripts)

```javascript
// Save token and user ID for later requests
if (pm.response.code === 201) {
    var jsonData = pm.response.json();
    pm.environment.set("auth_token", jsonData.token);
    pm.environment.set("user_id", jsonData.user.id);
    console.log("Token saved: " + jsonData.token);
    console.log("User ID saved: " + jsonData.user.id);
}

pm.test("Status code is 201", function () {
    pm.response.to.have.status(201);
});

pm.test("Response has message, user, and token", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property("message");
    pm.expect(jsonData).to.have.property("user");
    pm.expect(jsonData).to.have.property("token");
    pm.expect(jsonData.user).to.have.property("id");
    pm.expect(jsonData.user).to.have.property("name");
    pm.expect(jsonData.user).to.have.property("email");
    pm.expect(jsonData.token).to.be.a("string");
});
```

---

## 2. POST /api/login - Login

**Description:** Authenticate with email and password to receive an authentication token. All previous tokens are revoked.

### Request

- **Method:** `POST`
- **URL:** `{{base_url}}/login`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Content-Type | application/json |
  | Accept | application/json |

### Request Body (raw JSON)

```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

### Validation Rules

| Field | Rules |
|-------|-------|
| `email` | Required, string, valid email format |
| `password` | Required, string |

### Expected Responses

**200 OK:**
```json
{
    "message": "Login successful",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "created_at": "2026-05-28T10:00:00.000000Z",
        "updated_at": "2026-05-28T10:00:00.000000Z"
    },
    "token": "2|xyzABCdefGHIjklMNOpqrSTUvwx..."
}
```

**422 Validation Error:**
```json
{
    "message": "The provided credentials are incorrect.",
    "errors": {
        "email": ["The provided credentials are incorrect."]
    }
}
```

### Postman Tests (Scripts)

```javascript
// Save token and user ID for later requests
if (pm.response.code === 200) {
    var jsonData = pm.response.json();
    pm.environment.set("auth_token", jsonData.token);
    pm.environment.set("user_id", jsonData.user.id);
    console.log("Token saved: " + jsonData.token);
    console.log("User ID saved: " + jsonData.user.id);
}

pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has message, user, and token", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property("message");
    pm.expect(jsonData).to.have.property("user");
    pm.expect(jsonData).to.have.property("token");
    pm.expect(jsonData.message).to.eql("Login successful");
});
```

---

## 3. POST /api/logout - Logout

**Description:** Revoke the current authentication token.

### Request

- **Method:** `POST`
- **URL:** `{{base_url}}/logout`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Expected Responses

**200 OK:**
```json
{
    "message": "Logged out successfully"
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has success message", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.message).to.eql("Logged out successfully");
});
```

---

## 4. GET /api/profile - Get Authenticated User Profile

**Description:** Retrieve the currently authenticated user's profile.

### Request

- **Method:** `GET`
- **URL:** `{{base_url}}/profile`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Expected Responses

**200 OK:**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2026-05-28T10:00:00.000000Z",
    "updated_at": "2026-05-28T10:00:00.000000Z"
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has user data", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property("id");
    pm.expect(jsonData).to.have.property("name");
    pm.expect(jsonData).to.have.property("email");
    pm.expect(jsonData).to.have.property("created_at");
    pm.expect(jsonData).to.have.property("updated_at");
});
```

---

## 5. GET /api/user - Get Authenticated User (Alias)

**Description:** Same as `/api/profile`. Retrieve the currently authenticated user's profile.

### Request

- **Method:** `GET`
- **URL:** `{{base_url}}/user`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Expected Responses

**200 OK:**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2026-05-28T10:00:00.000000Z",
    "updated_at": "2026-05-28T10:00:00.000000Z"
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has user data", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property("id");
    pm.expect(jsonData).to.have.property("name");
    pm.expect(jsonData).to.have.property("email");
});
```

---

## 6. POST /api/users - Create User

**Description:** Create a new user. Requires authentication.

### Request

- **Method:** `POST`
- **URL:** `{{base_url}}/users`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Content-Type | application/json |
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Request Body (raw JSON)

```json
{
    "name": "Jane Smith",
    "email": "jane@example.com",
    "password": "password123"
}
```

### Validation Rules

| Field | Rules |
|-------|-------|
| `name` | Required, string, max 255 characters |
| `email` | Required, string, valid email format, max 255 characters, unique in users table |
| `password` | Required, string, min 8 characters |

### Expected Responses

**201 Created:**
```json
{
    "message": "User created successfully",
    "user": {
        "name": "Jane Smith",
        "email": "jane@example.com",
        "updated_at": "2026-05-28T10:00:00.000000Z",
        "created_at": "2026-05-28T10:00:00.000000Z",
        "id": 2
    }
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

**422 Validation Error:**
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 201", function () {
    pm.response.to.have.status(201);
});

pm.test("Response has message and user", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData).to.have.property("message");
    pm.expect(jsonData).to.have.property("user");
    pm.expect(jsonData.user).to.have.property("id");
    pm.expect(jsonData.user).to.have.property("name");
    pm.expect(jsonData.user).to.have.property("email");
});
```

---

## 7. GET /api/users/{id} - Get User by ID

**Description:** Retrieve a specific user's profile by their ID. Users can only access their own profile.

### Request

- **Method:** `GET`
- **URL:** `{{base_url}}/users/{{user_id}}`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Path Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | integer | The user ID |

### Expected Responses

**200 OK:**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2026-05-28T10:00:00.000000Z",
    "updated_at": "2026-05-28T10:00:00.000000Z"
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

**403 Forbidden:**
```json
{
    "error": "Forbidden"
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has correct user ID", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.id).to.eql(parseInt(pm.environment.get("user_id")));
});
```

---

## 8. PUT /api/users/{id} - Update User

**Description:** Update the authenticated user's profile. Users can only update their own profile.

### Request

- **Method:** `PUT`
- **URL:** `{{base_url}}/users/{{user_id}}`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Content-Type | application/json |
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Path Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | integer | The user ID |

### Request Body (raw JSON)

```json
{
    "name": "John Updated",
    "email": "john.updated@example.com"
}
```

### Validation Rules

| Field | Rules |
|-------|-------|
| `name` | Sometimes required (optional), string, max 255 characters |
| `email` | Sometimes required (optional), string, valid email format, max 255 characters, unique in users table (except current user) |
| `password` | Sometimes required (optional), string, min 8 characters |

### Expected Responses

**200 OK:**
```json
{
    "message": "User updated successfully",
    "user": {
        "id": 1,
        "name": "John Updated",
        "email": "john.updated@example.com",
        "updated_at": "2026-05-28T11:00:00.000000Z",
        "created_at": "2026-05-28T10:00:00.000000Z"
    }
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

**403 Forbidden:**
```json
{
    "error": "Forbidden"
}
```

**422 Validation Error:**
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has success message", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.message).to.eql("User updated successfully");
});

pm.test("Updated name is correct", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.user.name).to.eql("John Updated");
});
```

---

## 9. DELETE /api/users/{id} - Delete User

**Description:** Delete the authenticated user's account. Users can only delete their own account.

### Request

- **Method:** `DELETE`
- **URL:** `{{base_url}}/users/{{user_id}}`
- **Headers:**
  | Key | Value |
  |-----|-------|
  | Accept | application/json |
  | Authorization | Bearer {{auth_token}} |

### Path Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | integer | The user ID |

### Expected Responses

**200 OK:**
```json
{
    "message": "User deleted successfully"
}
```

**401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```

**403 Forbidden:**
```json
{
    "error": "Forbidden"
}
```

### Postman Tests (Scripts)

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});

pm.test("Response has success message", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.message).to.eql("User deleted successfully");
});
```

---

## Testing Workflow (Recommended Order)

Follow this sequence to test the complete API flow:

### Step 1: Register a New User
```
POST /api/register
```
- Send request with name, email, password, password_confirmation
- Save `auth_token` and `user_id` from response

### Step 2: Get Your Profile
```
GET /api/profile
```
- Verify the authenticated user data is returned correctly

### Step 3: Logout
```
POST /api/logout
```
- Token is now revoked

### Step 4: Login Again
```
POST /api/login
```
- Send the same email/password
- Save the new `auth_token`

### Step 5: Get User by ID
```
GET /api/users/{user_id}
```
- Verify the correct user data is returned
- Test with different user IDs to verify 403 Forbidden response

### Step 6: Update User
```
PUT /api/users/{user_id}
```
- Update user name and/or email
- Verify the updated data in response

### Step 7: Create Another User
```
POST /api/users
```
- Create a second user with your authenticated session

### Step 8: Delete User (Optional - Destructive)
```
DELETE /api/users/{user_id}
```
- Delete the user account
- Verify the success message

---

## Error Testing Scenarios

### 1. Missing Authentication Token
**Request:** Send any protected request without the Authorization header.
**Expected:** 401 Unauthorized response with JSON body.

### 2. Invalid Token
**Request:** Send request with `Authorization: Bearer invalid_token_here`
**Expected:** 401 Unauthorized response.

### 3. Expired/Revoked Token
**Request:** Login, logout, then use the old token.
**Expected:** 401 Unauthorized response.

### 4. Duplicate Email on Register
**Request:** Register with an email that already exists.
**Expected:** 422 Validation Error with "The email has already been taken."

### 5. Password Mismatch on Register
**Request:** Register with different `password` and `password_confirmation`.
**Expected:** 422 Validation Error with "The password confirmation does not match."

### 6. Short Password
**Request:** Register or create user with password less than 8 characters.
**Expected:** 422 Validation Error with password validation message.

### 7. Invalid Email Format
**Request:** Register or create user with invalid email format.
**Expected:** 422 Validation Error with email format validation message.

### 8. Access Other User's Profile
**Request:** Use a different user's ID to access their profile via `/api/users/{id}`.
**Expected:** 403 Forbidden response.

### 9. Missing Required Fields
**Request:** Register without name, email, or password.
**Expected:** 422 Validation Error with specific field error messages.

### 10. Wrong Password on Login
**Request:** Login with correct email but wrong password.
**Expected:** 422 Validation Error with "The provided credentials are incorrect."

---

## cURL Equivalents

### Register
```bash
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"John Doe","email":"john@example.com","password":"password123","password_confirmation":"password123"}'
```

### Login
```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"john@example.com","password":"password123"}'
```

### Logout
```bash
curl -X POST http://127.0.0.1:8000/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Get Profile
```bash
curl -X GET http://127.0.0.1:8000/api/profile \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Get User by ID
```bash
curl -X GET http://127.0.0.1:8000/api/users/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Update User
```bash
curl -X PUT http://127.0.0.1:8000/api/users/1 \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{"name":"John Updated","email":"john.updated@example.com"}'
```

### Delete User
```bash
curl -X DELETE http://127.0.0.1:8000/api/users/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Upload Profile Image
```bash
curl -X POST http://127.0.0.1:8000/api/upload/profile-image \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -F "image=@/path/to/image.jpg"
```

### Upload Service Image
```bash
curl -X POST http://127.0.0.1:8000/api/upload/service-image/1 \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -F "image=@/path/to/service.jpg" \
  -F "is_primary=true"
```

### Upload Technician Document
```bash
curl -X POST http://127.0.0.1:8000/api/upload/technician-doc/1 \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -F "document=@/path/to/aadhaar.pdf" \
  -F "document_type=aadhaar"
```

### Cancel Booking
```bash
curl -X POST http://127.0.0.1:8000/api/bookings/1/cancel \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{"cancelled_reason":"Change of plans"}'
```

### Send OTP
```bash
curl -X POST http://127.0.0.1:8000/api/send-otp \
  -H "Content-Type: application/json" \
  -d '{"phone":"9876543210"}'
```

### Verify OTP
```bash
curl -X POST http://127.0.0.1:8000/api/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"phone":"9876543210","otp":"123456"}'
```

### Get Notification Settings
```bash
curl -X GET http://127.0.0.1:8000/api/notification-settings \
  -H "Authorization: Bearer ADMIN_TOKEN"
```

### Update Notification Setting
```bash
curl -X PUT http://127.0.0.1:8000/api/notification-settings/1 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -d '{"email_enabled":true,"sms_enabled":false}'
```

### Send SMS (Admin)
```bash
curl -X POST http://127.0.0.1:8000/api/send-sms \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ADMIN_TOKEN" \
  -d '{"phone":"9876543210","message":"Your booking is confirmed!"}'
```

---

## Notes

1. `POST /api/register`, `POST /api/login`, `POST /api/send-otp`, `POST /api/verify-otp` are **public** - no authentication required.
2. All other `/api/*` endpoints require a valid Bearer token via `Authorization` header.
3. The API uses **Laravel Sanctum** for token-based authentication.
4. On login, all previous tokens for the user are revoked (single-device session).
5. Users can only access, update, or delete their own profiles.
6. Passwords are automatically hashed before storage.
7. All responses are in JSON format.
8. The `password` field is automatically excluded from all user responses.
9. The `Authorization` header format is: `Bearer {token}` (no quotes around the token).
10. File uploads use `multipart/form-data` content type.
11. Admin can enable/disable email and SMS notifications via `/api/notification-settings`.
12. Booking cancellation automatically handles refunds for paid bookings.
13. OTP is valid for 10 minutes with max 3 verification attempts.
