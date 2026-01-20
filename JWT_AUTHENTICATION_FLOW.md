# JWT Authentication Flow Documentation

## Overview

This document explains the complete JWT (JSON Web Token) authentication flow for the Demo application, covering both backend (Laravel/PHP) and frontend (Angular) implementations.

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Backend Implementation (Laravel/PHP)](#backend-implementation-laravelphp)
3. [Frontend Implementation (Angular)](#frontend-implementation-angular)
4. [Authentication Flow Diagrams](#authentication-flow-diagrams)
5. [API Endpoints Reference](#api-endpoints-reference)
6. [Error Handling](#error-handling)
7. [Security Best Practices](#security-best-practices)

---

## Architecture Overview

### JWT Authentication Flow

```
┌─────────────┐                    ┌─────────────┐                    ┌─────────────┐
│   Frontend  │                    │   Backend   │                    │  Database   │
│  (Angular)  │                    │  (Laravel)  │                    │             │
└──────┬──────┘                    └──────┬──────┘                    └──────┬──────┘
       │                                   │                                   │
       │  1. POST /api/login               │                                   │
       │  {email, password}               │                                   │
       ├──────────────────────────────────>│                                   │
       │                                   │  2. Validate credentials          │
       │                                   ├───────────────────────────────────>│
       │                                   │  3. User found                    │
       │                                   │<───────────────────────────────────┤
       │                                   │                                   │
       │                                   │  4. Generate JWT token            │
       │                                   │                                   │
       │  5. Return token + user info      │                                   │
       │<──────────────────────────────────┤                                   │
       │                                   │                                   │
       │  6. Store token (localStorage)    │                                   │
       │                                   │                                   │
       │  7. POST /api/protected-route     │                                   │
       │  Header: Authorization: Bearer    │                                   │
       │  {token}                          │                                   │
       ├───────────────────────────────────>│                                   │
       │                                   │  8. Validate token                │
       │                                   │                                   │
       │  9. Return protected data         │                                   │
       │<──────────────────────────────────┤                                   │
       │                                   │                                   │
       │  10. POST /api/logout             │                                   │
       │  Header: Authorization: Bearer   │                                   │
       │  {token}                          │                                   │
       ├───────────────────────────────────>│                                   │
       │                                   │  11. Invalidate token             │
       │                                   │                                   │
       │  12. Success response             │                                   │
       │<──────────────────────────────────┤                                   │
       │                                   │                                   │
       │  13. Remove token from storage    │                                   │
       │                                   │                                   │
```

---

## Backend Implementation (Laravel/PHP)

### 1. JWT Middleware (`app/Http/Middleware/JwtMiddleware.php`)

**Purpose**: Centralized token validation for all protected routes.

**Responsibilities**:
- Extract JWT token from `Authorization` header
- Validate token signature and expiration
- Authenticate user from token
- Return appropriate HTTP status codes

**Status Codes**:
- `401 Unauthorized`: Token expired, missing, or user not found
- `403 Forbidden`: Invalid token signature

**Implementation**:

```php
public function handle(Request $request, Closure $next): Response
{
    try {
        $user = JWTAuth::parseToken()->authenticate();
        
        if (!$user) {
            return response()->json([
                'hasError' => true,
                'error' => 'User not found',
                'message' => 'The token is valid but the user does not exist'
            ], 401);
        }
        
    } catch (TokenExpiredException $e) {
        // 401: Token expired
        return response()->json([
            'hasError' => true,
            'error' => 'Token expired',
            'message' => 'Your session has expired. Please login again.'
        ], 401);
        
    } catch (TokenInvalidException $e) {
        // 403: Invalid token
        return response()->json([
            'hasError' => true,
            'error' => 'Token invalid',
            'message' => 'The provided token is invalid.'
        ], 403);
        
    } catch (JWTException $e) {
        // 401: Token missing
        return response()->json([
            'hasError' => true,
            'error' => 'Token absent',
            'message' => 'Authorization token not found.'
        ], 401);
    }

    return $next($request);
}
```

### 2. Auth Controller (`app/Http/Controllers/AuthController.php`)

**Endpoints**:

#### Login (`POST /api/login`)
- **Public Route**: No authentication required
- **Request Body**:
  ```json
  {
    "email": "user@example.com",
    "password": "password123"
  }
  ```
- **Success Response (200)**:
  ```json
  {
    "hasError": false,
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com"
    }
  }
  ```
- **Error Response (401)**:
  ```json
  {
    "hasError": true,
    "message": "Invalid email or password"
  }
  ```

#### Logout (`POST /api/logout`)
- **Protected Route**: Requires JWT token
- **Headers Required**:
  ```
  Authorization: Bearer {token}
  ```
- **Success Response (200)**:
  ```json
  {
    "hasError": false,
    "message": "Successfully logged out"
  }
  ```
- **Process**:
  1. Extract token from Authorization header
  2. Invalidate token (add to blacklist)
  3. Return success response

#### Get Current User (`GET /api/me`)
- **Protected Route**: Requires JWT token
- **Success Response (200)**:
  ```json
  {
    "hasError": false,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com"
    }
  }
  ```

#### Refresh Token (`POST /api/refresh`)
- **Protected Route**: Requires JWT token
- **Purpose**: Get a new token before current one expires
- **Success Response (200)**: Same as login response

### 3. Route Protection (`routes/api.php`)

**Public Routes** (No authentication):
```php
Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);
```

**Protected Routes** (Require JWT):
```php
Route::middleware(['jwt.verify'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::get('me', [AuthController::class, 'me']);
    Route::get('dashboard', [DashboardController::class, 'index']);
    // Add more protected routes here
});
```

### 4. User Model (`app/Models/User.php`)

**Required Implementation**:
- Must implement `JWTSubject` interface
- Must have `getJWTIdentifier()` method
- Must have `getJWTCustomClaims()` method

```php
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    protected $casts = [
        'password' => 'hashed', // Auto-hash passwords
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}
```

---

## Frontend Implementation (Angular)

### 1. Auth Service (`auth.service.ts`)

**Responsibilities**:
- Handle login/logout
- Store/retrieve JWT token
- Decode token to check expiration
- Provide authentication state

**Implementation**:

```typescript
import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, BehaviorSubject } from 'rxjs';
import { tap } from 'rxjs/operators';
import { jwtDecode } from 'jwt-decode';

@Injectable({
  providedIn: 'root'
})
export class AuthService {
  private apiUrl = 'http://127.0.0.1:8001/api';
  private tokenKey = 'jwt_token';
  private currentUserSubject = new BehaviorSubject<any>(null);
  public currentUser$ = this.currentUserSubject.asObservable();

  constructor(private http: HttpClient) {
    this.loadToken();
  }

  login(email: string, password: string): Observable<any> {
    return this.http.post(`${this.apiUrl}/login`, { email, password })
      .pipe(
        tap((response: any) => {
          if (response.access_token) {
            this.setToken(response.access_token);
            this.currentUserSubject.next(response.user);
          }
        })
      );
  }

  logout(): Observable<any> {
    return this.http.post(`${this.apiUrl}/logout`, {})
      .pipe(
        tap(() => {
          this.removeToken();
          this.currentUserSubject.next(null);
        })
      );
  }

  getCurrentUser(): Observable<any> {
    return this.http.get(`${this.apiUrl}/me`);
  }

  getToken(): string | null {
    return localStorage.getItem(this.tokenKey);
  }

  private setToken(token: string): void {
    localStorage.setItem(this.tokenKey, token);
  }

  private removeToken(): void {
    localStorage.removeItem(this.tokenKey);
  }

  isAuthenticated(): boolean {
    const token = this.getToken();
    if (!token) return false;
    
    try {
      const decoded: any = jwtDecode(token);
      const currentTime = Date.now() / 1000;
      
      // Check if token is expired
      if (decoded.exp < currentTime) {
        this.removeToken();
        return false;
      }
      
      return true;
    } catch (error) {
      this.removeToken();
      return false;
    }
  }

  isTokenExpired(): boolean {
    const token = this.getToken();
    if (!token) return true;
    
    try {
      const decoded: any = jwtDecode(token);
      const currentTime = Date.now() / 1000;
      return decoded.exp < currentTime;
    } catch (error) {
      return true;
    }
  }

  private loadToken(): void {
    const token = this.getToken();
    if (token && this.isAuthenticated()) {
      // Optionally load user data
      this.getCurrentUser().subscribe({
        next: (user) => this.currentUserSubject.next(user.user),
        error: () => this.removeToken()
      });
    }
  }
}
```

### 2. Auth Guard (`auth.guard.ts`)

**Purpose**: Protect routes that require authentication

**Implementation**:

```typescript
import { Injectable } from '@angular/core';
import { CanActivate, Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { AuthService } from './auth.service';

@Injectable({
  providedIn: 'root'
})
export class AuthGuard implements CanActivate {
  
  constructor(
    private authService: AuthService,
    private router: Router
  ) {}

  canActivate(
    route: ActivatedRouteSnapshot,
    state: RouterStateSnapshot
  ): boolean {
    if (this.authService.isAuthenticated()) {
      return true;
    }

    // Redirect to login page
    this.router.navigate(['/login'], {
      queryParams: { returnUrl: state.url }
    });
    
    return false;
  }
}
```

**Usage in Routes**:

```typescript
const routes: Routes = [
  { path: 'login', component: LoginComponent },
  { 
    path: 'dashboard', 
    component: DashboardComponent,
    canActivate: [AuthGuard] // Protect this route
  },
  { 
    path: 'profile', 
    component: ProfileComponent,
    canActivate: [AuthGuard] // Protect this route
  }
];
```

### 3. HTTP Interceptor (`auth.interceptor.ts`)

**Purpose**: 
- Automatically add JWT token to all HTTP requests
- Handle 401/403 errors globally
- Redirect to login on authentication failure

**Implementation**:

```typescript
import { Injectable } from '@angular/core';
import { HttpInterceptor, HttpRequest, HttpHandler, HttpErrorResponse } from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';

@Injectable()
export class AuthInterceptor implements HttpInterceptor {
  
  constructor(
    private authService: AuthService,
    private router: Router
  ) {}

  intercept(req: HttpRequest<any>, next: HttpHandler): Observable<any> {
    const token = this.authService.getToken();
    
    // Add token to request header if available
    if (token) {
      req = req.clone({
        setHeaders: {
          Authorization: `Bearer ${token}`
        }
      });
    }

    return next.handle(req).pipe(
      catchError((error: HttpErrorResponse) => {
        // Handle 401 Unauthorized
        if (error.status === 401) {
          // Token expired or invalid
          this.authService.removeToken();
          this.router.navigate(['/login'], {
            queryParams: { 
              returnUrl: this.router.url,
              reason: 'session_expired'
            }
          });
        }
        
        // Handle 403 Forbidden
        if (error.status === 403) {
          // Invalid token
          this.authService.removeToken();
          this.router.navigate(['/login'], {
            queryParams: { 
              returnUrl: this.router.url,
              reason: 'invalid_token'
            }
          });
        }

        return throwError(() => error);
      })
    );
  }
}
```

**Register Interceptor in `app.config.ts`**:

```typescript
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { HTTP_INTERCEPTORS } from '@angular/common/http';
import { AuthInterceptor } from './auth.interceptor';

export const appConfig: ApplicationConfig = {
  providers: [
    provideHttpClient(),
    {
      provide: HTTP_INTERCEPTORS,
      useClass: AuthInterceptor,
      multi: true
    }
  ]
};
```

### 4. Auto-Logout on Token Expiry

**Implementation in Component**:

```typescript
import { Component, OnInit, OnDestroy } from '@angular/core';
import { AuthService } from './auth.service';
import { Router } from '@angular/router';
import { interval, Subscription } from 'rxjs';

@Component({
  selector: 'app-root',
  templateUrl: './app.component.html'
})
export class AppComponent implements OnInit, OnDestroy {
  private tokenCheckSubscription?: Subscription;

  constructor(
    private authService: AuthService,
    private router: Router
  ) {}

  ngOnInit() {
    // Check token expiration every 60 seconds
    this.tokenCheckSubscription = interval(60000).subscribe(() => {
      if (this.authService.isTokenExpired()) {
        this.handleTokenExpiry();
      }
    });
  }

  ngOnDestroy() {
    this.tokenCheckSubscription?.unsubscribe();
  }

  private handleTokenExpiry() {
    this.authService.logout().subscribe({
      next: () => {
        this.router.navigate(['/login'], {
          queryParams: { reason: 'token_expired' }
        });
      },
      error: () => {
        // Even if logout fails, remove token and redirect
        this.authService.removeToken();
        this.router.navigate(['/login'], {
          queryParams: { reason: 'token_expired' }
        });
      }
    });
  }
}
```

---

## Authentication Flow Diagrams

### Login Flow

```
User enters credentials
        │
        ▼
Frontend: POST /api/login
        │
        ▼
Backend: Validate credentials
        │
        ├─ Invalid → Return 401
        │
        └─ Valid → Generate JWT token
                  │
                  ▼
           Return token + user info
                  │
                  ▼
Frontend: Store token in localStorage
                  │
                  ▼
           Update auth state
                  │
                  ▼
           Redirect to dashboard
```

### Protected Route Access Flow

```
User navigates to protected route
        │
        ▼
AuthGuard: Check if authenticated
        │
        ├─ No token → Redirect to login
        │
        └─ Has token → Check expiration
                      │
                      ├─ Expired → Remove token → Redirect to login
                      │
                      └─ Valid → Allow access
                                 │
                                 ▼
                          HTTP Interceptor adds token to header
                                 │
                                 ▼
                          Backend validates token
                                 │
                                 ├─ Invalid → Return 401/403
                                 │
                                 └─ Valid → Return data
```

### Logout Flow

```
User clicks logout
        │
        ▼
Frontend: POST /api/logout (with token)
        │
        ▼
Backend: Invalidate token (add to blacklist)
        │
        ▼
Backend: Return success
        │
        ▼
Frontend: Remove token from localStorage
        │
        ▼
Frontend: Clear auth state
        │
        ▼
Frontend: Redirect to login
```

---

## API Endpoints Reference

### Base URL
```
http://127.0.0.1:8001/api
```

### Public Endpoints

#### 1. Login
- **Method**: `POST`
- **Endpoint**: `/login`
- **Auth Required**: No
- **Request**:
  ```json
  {
    "email": "user@example.com",
    "password": "password123"
  }
  ```
- **Success Response (200)**:
  ```json
  {
    "hasError": false,
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": { "id": 1, "name": "John", "email": "user@example.com" }
  }
  ```
- **Error Response (401)**:
  ```json
  {
    "hasError": true,
    "message": "Invalid email or password"
  }
  ```

#### 2. Register
- **Method**: `POST`
- **Endpoint**: `/register`
- **Auth Required**: No
- **Request**:
  ```json
  {
    "username": "John Doe",
    "email": "user@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }
  ```

### Protected Endpoints

**All protected endpoints require**:
```
Authorization: Bearer {token}
```

#### 3. Logout
- **Method**: `POST`
- **Endpoint**: `/logout`
- **Auth Required**: Yes

#### 4. Get Current User
- **Method**: `GET`
- **Endpoint**: `/me`
- **Auth Required**: Yes

#### 5. Refresh Token
- **Method**: `POST`
- **Endpoint**: `/refresh`
- **Auth Required**: Yes

---

## Error Handling

### Backend Error Responses

#### 401 Unauthorized (Token Expired)
```json
{
  "hasError": true,
  "error": "Token expired",
  "message": "Your session has expired. Please login again."
}
```

#### 401 Unauthorized (Token Missing)
```json
{
  "hasError": true,
  "error": "Token absent",
  "message": "Authorization token not found."
}
```

#### 403 Forbidden (Invalid Token)
```json
{
  "hasError": true,
  "error": "Token invalid",
  "message": "The provided token is invalid."
}
```

### Frontend Error Handling

The HTTP Interceptor automatically handles:
- **401**: Removes token, redirects to login
- **403**: Removes token, redirects to login
- **Other errors**: Passes through to component for specific handling

---

## Security Best Practices

### Backend

1. **Token Expiration**: Set reasonable TTL (default: 60 minutes)
2. **Token Blacklisting**: Invalidate tokens on logout
3. **HTTPS**: Always use HTTPS in production
4. **CORS**: Configure CORS properly for frontend domain
5. **Rate Limiting**: Implement rate limiting on login endpoint
6. **Password Hashing**: Use Laravel's built-in password hashing

### Frontend

1. **Token Storage**: Store token in `localStorage` (or `sessionStorage` for better security)
2. **Token Validation**: Check expiration before making requests
3. **Auto-Logout**: Implement automatic logout on token expiry
4. **Secure Storage**: Consider using encrypted storage for sensitive apps
5. **XSS Protection**: Sanitize user inputs to prevent XSS attacks
6. **HTTPS**: Always use HTTPS in production

### Token Security

1. **Never expose token in URLs**
2. **Never log tokens**
3. **Use short expiration times**
4. **Implement refresh token mechanism for long sessions**
5. **Validate token on every request**

---

## Testing the Flow

### 1. Test Login
```bash
curl -X POST http://127.0.0.1:8001/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

### 2. Test Protected Route (with token)
```bash
curl -X GET http://127.0.0.1:8001/api/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 3. Test Logout
```bash
curl -X POST http://127.0.0.1:8001/api/logout \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 4. Test Token Expiry
```bash
# Use expired token
curl -X GET http://127.0.0.1:8001/api/me \
  -H "Authorization: Bearer EXPIRED_TOKEN"
# Should return 401
```

---

## Troubleshooting

### Common Issues

1. **"Token absent" error**
   - Check if token is being sent in Authorization header
   - Format: `Authorization: Bearer {token}`

2. **"Token expired" error**
   - Token has passed expiration time
   - User needs to login again or refresh token

3. **"Token invalid" error**
   - Token signature doesn't match
   - Token may be corrupted or from different secret key

4. **CORS errors**
   - Configure CORS in Laravel config
   - Ensure frontend origin is allowed

5. **401 on login**
   - Check user exists in database
   - Verify password is correct
   - Check password hashing is working

---

## Summary

This JWT authentication system provides:

✅ **Secure authentication** with stateless tokens  
✅ **Centralized token validation** via middleware  
✅ **Proper error handling** with appropriate HTTP status codes  
✅ **Frontend protection** with Auth Guards  
✅ **Automatic token management** via HTTP Interceptor  
✅ **Token expiry handling** with auto-logout  
✅ **Consistent API responses** across all endpoints  

The implementation follows Laravel and Angular best practices for secure, scalable authentication.
