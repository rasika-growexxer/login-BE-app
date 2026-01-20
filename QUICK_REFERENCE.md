# JWT Authentication - Quick Reference Guide

## Backend (Laravel) Quick Setup

### 1. Middleware Registration
**File**: `app/Http/Kernel.php`
```php
protected $middlewareAliases = [
    'jwt.verify' => \App\Http\Middleware\JwtMiddleware::class,
];
```

### 2. Route Protection
**File**: `routes/api.php`
```php
// Public routes
Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

// Protected routes
Route::middleware(['jwt.verify'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
});
```

### 3. Status Codes Reference

| Status Code | Meaning | When It Occurs |
|------------|---------|----------------|
| **401** | Unauthorized | Token expired, missing, or user not found |
| **403** | Forbidden | Invalid token signature |
| **200** | Success | Request successful |
| **422** | Validation Error | Invalid input data |

---

## Frontend (Angular) Quick Setup

### 1. Install Required Packages
```bash
npm install jwt-decode
```

### 2. Auth Service Methods

```typescript
// Login
this.authService.login(email, password).subscribe(...)

// Logout
this.authService.logout().subscribe(...)

// Check authentication
if (this.authService.isAuthenticated()) { ... }

// Get token
const token = this.authService.getToken();
```

### 3. Auth Guard Usage
```typescript
{ path: 'dashboard', component: DashboardComponent, canActivate: [AuthGuard] }
```

### 4. HTTP Interceptor
- Automatically adds `Authorization: Bearer {token}` header
- Handles 401/403 errors globally
- Redirects to login on auth failure

---

## API Request Examples

### Login Request
```bash
POST /api/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

### Protected Request
```bash
GET /api/me
Authorization: Bearer {token}
```

### Logout Request
```bash
POST /api/logout
Authorization: Bearer {token}
```

---

## Error Response Format

All errors follow this format:
```json
{
  "hasError": true,
  "error": "Error type",
  "message": "Human readable message"
}
```

---

## Token Structure

JWT tokens contain:
- **Header**: Algorithm and token type
- **Payload**: User ID, expiration time (exp), issued at (iat)
- **Signature**: HMAC signature

**Decode token** (frontend):
```typescript
import { jwtDecode } from 'jwt-decode';
const decoded = jwtDecode(token);
console.log(decoded.exp); // Expiration timestamp
```

---

## Common Tasks

### Check if token is expired (Frontend)
```typescript
const decoded: any = jwtDecode(token);
const isExpired = decoded.exp < (Date.now() / 1000);
```

### Add token to request (Manual)
```typescript
headers: {
  'Authorization': `Bearer ${token}`
}
```

### Remove token on logout (Frontend)
```typescript
localStorage.removeItem('jwt_token');
```

---

## Testing Commands

### Test Login
```bash
curl -X POST http://127.0.0.1:8001/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

### Test Protected Route
```bash
curl -X GET http://127.0.0.1:8001/api/me \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Test Logout
```bash
curl -X POST http://127.0.0.1:8001/api/logout \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## File Structure

### Backend
```
app/
├── Http/
│   ├── Controllers/
│   │   └── AuthController.php      # Login, logout, register endpoints
│   └── Middleware/
│       └── JwtMiddleware.php        # Token validation middleware
├── Models/
│   └── User.php                     # Must implement JWTSubject
routes/
└── api.php                          # Route definitions
```

### Frontend
```
src/
├── app/
│   ├── services/
│   │   └── auth.service.ts          # Authentication service
│   ├── guards/
│   │   └── auth.guard.ts            # Route protection guard
│   └── interceptors/
│       └── auth.interceptor.ts      # HTTP interceptor
```

---

## Key Points to Remember

1. ✅ **Backend**: All protected routes use `jwt.verify` middleware
2. ✅ **Backend**: Returns 401 for expired/missing tokens, 403 for invalid tokens
3. ✅ **Frontend**: Store token in localStorage after login
4. ✅ **Frontend**: Check token expiration before making requests
5. ✅ **Frontend**: Remove token on logout and 401/403 errors
6. ✅ **Frontend**: Use AuthGuard to protect routes
7. ✅ **Frontend**: HTTP Interceptor handles token automatically

---

For detailed documentation, see `JWT_AUTHENTICATION_FLOW.md`
