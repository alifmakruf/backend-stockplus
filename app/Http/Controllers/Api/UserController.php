<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function ensureSuperadmin(Request $request): ?JsonResponse
    {
        if ($request->user()?->role !== 'Superadmin') {
            return response()->json(['message' => 'Hanya Superadmin yang dapat mengelola user.'], 403);
        }

        return null;
    }

    public function index(Request $request): JsonResponse
    {
        if ($err = $this->ensureSuperadmin($request)) {
            return $err;
        }

        $users = User::query()
            ->orderBy('id')
            ->get(['id', 'name', 'username', 'role', 'shift', 'created_at']);

        return response()->json(['users' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($err = $this->ensureSuperadmin($request)) {
            return $err;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:4'],
            'passkey' => ['nullable', 'string', 'min:4', 'max:20'],
            'role' => ['required', Rule::in(['Karyawan', 'Admin', 'Superadmin'])],
            'shift' => ['required', Rule::in(['Pagi', 'Siang'])],
        ]);

        $username = strtolower(trim($data['username']));
        $user = User::create([
            'name' => trim($data['name']),
            'username' => $username,
            'email' => "{$username}@stockplus.local",
            'password' => $data['password'],
            'passkey' => ! empty($data['passkey']) ? $data['passkey'] : null,
            'role' => $data['role'],
            'shift' => $data['shift'],
        ]);

        return response()->json([
            'user' => $user->only(['id', 'name', 'username', 'role', 'shift', 'created_at']),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureSuperadmin($request)) {
            return $err;
        }

        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:4'],
            'passkey' => ['nullable', 'string', 'min:4', 'max:20'],
            'role' => ['required', Rule::in(['Karyawan', 'Admin', 'Superadmin'])],
            'shift' => ['required', Rule::in(['Pagi', 'Siang'])],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== 'Superadmin') {
            return response()->json(['message' => 'Tidak dapat menurunkan role akun sendiri.'], 422);
        }

        $username = strtolower(trim($data['username']));
        $payload = [
            'name' => trim($data['name']),
            'username' => $username,
            'email' => "{$username}@stockplus.local",
            'role' => $data['role'],
            'shift' => $data['shift'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }
        if ($request->has('passkey') && $data['passkey'] !== null && $data['passkey'] !== '') {
            $payload['passkey'] = $data['passkey'];
        }

        $user->update($payload);

        return response()->json([
            'user' => $user->only(['id', 'name', 'username', 'role', 'shift', 'created_at']),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureSuperadmin($request)) {
            return $err;
        }

        if ($id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun yang sedang login.'], 422);
        }

        User::findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }
}
