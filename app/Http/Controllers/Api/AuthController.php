<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->with('role.permissions')->where('email', $credentials['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Thông tin đăng nhập không chính xác.'], 422);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $abilities = $user->isAdmin()
            ? ['*']
            : $user->role->permissions->pluck('key')->all();

        return response()->json([
            'token' => $user->createToken($credentials['device_name'] ?? 'AppWork Desktop', $abilities)->plainTextToken,
            'user' => $this->userPayload($user),
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user()->load('role.permissions'))]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->label,
            'permissions' => $user->isAdmin()
                ? ['*']
                : $user->role?->permissions->pluck('key')->values()->all(),
        ];
    }
}
