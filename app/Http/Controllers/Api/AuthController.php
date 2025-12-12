<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * @tags Authentication
 */
class AuthController extends Controller
{
    /**
     * Register new user
     * 
     * Creates a new user account and returns authentication token.
     * 
     * @unauthenticated
     * 
     * @bodyParam name string required The user's full name. Example: John Doe
     * @bodyParam email string required The user's email address. Must be unique. Example: john@example.com
     * @bodyParam password string required The user's password. Minimum 8 characters. Example: password123
     * 
     * @response 201 {
     *   "message": "User registered successfully",
     *   "user": {"id": 1, "name": "John Doe", "email": "john@example.com"},
     *   "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJS..."
     * }
     * @response 422 {"errors": {"email": ["The email has already been taken."]}}
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->accessToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    /**
     * Login user
     * 
     * Authenticates a user with email and password and returns access token.
     * 
     * @unauthenticated
     * 
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password. Example: password123
     * 
     * @response 200 {
     *   "message": "Login successful",
     *   "user": {"id": 1, "name": "John Doe", "email": "john@example.com"},
     *   "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJS..."
     * }
     * @response 401 {"message": "Invalid credentials"}
     * @response 422 {"errors": {"email": ["The email field is required."]}}
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('auth_token')->accessToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Logout user
     * 
     * Revokes the current access token and logs out the user.
     * 
     * @response 200 {"message": "Logged out successfully"}
     */
    public function logout(Request $request)
    {
        $request->user()->token()->revoke();
        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Get current user
     * 
     * Returns the authenticated user's profile information.
     * 
     * @response 200 {"id": 1, "name": "John Doe", "email": "john@example.com", "created_at": "2024-01-01T00:00:00.000000Z"}
     */
    public function user(Request $request)
    {
        return response()->json($request->user());
    }
}