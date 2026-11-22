<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
{
    $data = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $data['email'])->first();

    if (! $user || ! Hash::check($data['password'], $user->password)) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $abilities = $user->role === 'librarian'
        ? ['books:manage', 'users:manage', 'loans:read', 'loans:borrow', 'loans:return', 'profile:read']
        : ['loans:read', 'loans:borrow', 'loans:return', 'profile:read'];

    return response()->json([
        'token' => $user->createToken('api-token', $abilities)->plainTextToken,
        'abilities' => $abilities,
        'user' => $user->only(['id', 'name', 'email', 'role']),
    ]);
}

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}