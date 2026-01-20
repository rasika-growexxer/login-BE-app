<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

class JwtMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Attempt to authenticate user with token
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return response()->json([
                    'hasError' => true,
                    'error' => 'User not found',
                    'message' => 'The token is valid but the user does not exist'
                ], 401);
            }
            
        } catch (TokenExpiredException $e) {
            // Token has expired - Return 401
            return response()->json([
                'hasError' => true,
                'error' => 'Token expired',
                'message' => 'Your session has expired. Please login again.'
            ], 401);
            
        } catch (TokenInvalidException $e) {
            // Token is invalid - Return 403
            return response()->json([
                'hasError' => true,
                'error' => 'Token invalid',
                'message' => 'The provided token is invalid.'
            ], 403);
            
        } catch (JWTException $e) {
            // Token is missing or malformed - Return 401
            return response()->json([
                'hasError' => true,
                'error' => 'Token absent',
                'message' => 'Authorization token not found.'
            ], 401);
            
        } catch (\Exception $e) {
            // Other errors - Return 401
            return response()->json([
                'hasError' => true,
                'error' => 'Authorization failed',
                'message' => 'Could not authenticate user.'
            ], 401);
        }

        return $next($request);
    }
}