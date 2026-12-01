<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        // Role selalu customer: tidak boleh ditentukan dari request (mass-assignment protection).
        $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'customer']);

        return response()->json(['user' => $u, 'token' => $u->createToken('api')->plainTextToken], 201);
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $u = User::where('email', $d['email'])->first();
        if (!$u || !Hash::check($d['password'], $u->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        return response()->json(['user' => $u, 'token' => $u->createToken('api')->plainTextToken]);
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function user(Request $r)
    {
        return response()->json($r->user());
    }
}
