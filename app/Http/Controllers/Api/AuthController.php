<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['nullable', 'string'],
            'passkey' => ['nullable', 'string'],
            'shift' => ['nullable', 'in:Pagi,Siang'],
        ]);

        if (empty($data['password']) && empty($data['passkey'])) {
            return response()->json(['message' => 'Isi password atau passkey.'], 422);
        }

        try {
            $user = User::where('username', strtolower(trim($data['username'])))->first();
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal koneksi database: ' . $e->getMessage(),
            ], 500);
        }
        if (! $user) {
            return response()->json(['message' => 'Username tidak ditemukan.'], 401);
        }

        $passwordOk = ! empty($data['password']) && Hash::check($data['password'], $user->password);
        $passkeyOk = ! empty($data['passkey']) && $user->passkey && Hash::check($data['passkey'], $user->passkey);

        if (! $passwordOk && ! $passkeyOk) {
            return response()->json(['message' => 'Password atau passkey salah.'], 401);
        }

        $plainToken = Str::random(60);
        $user->forceFill([
            'api_token' => hash('sha256', $plainToken),
            'shift' => $data['shift'] ?? $user->shift,
        ])->save();

        return response()->json([
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role,
                'shift' => $user->shift,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json([
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'role' => $u->role,
            'shift' => $u->shift,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->forceFill(['api_token' => null])->save();

        return response()->json(['ok' => true]);
    }

    public function switchRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:Karyawan,Admin'],
            'pin' => ['nullable', 'string'],
        ]);

        if ($data['role'] === 'Admin') {
            $expected = (string) config('app.admin_mode_pin', '1111');
            if (($data['pin'] ?? '') !== $expected) {
                return response()->json(['message' => 'Password mode Admin salah.'], 403);
            }
        }

        $user = $request->user();
        $user->forceFill(['role' => $data['role']])->save();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role,
                'shift' => $user->shift,
            ],
        ]);
    }
}
