<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Exceptions\ApiException;
use App\Models\Role;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = new User(collect($data)->only(['name', 'email', 'phone', 'password'])->all());
        $user->role_id = Role::firstOrCreate(['name' => RoleName::Customer->value])->id;
        $user->save();

        return ApiResponse::ok($this->session($user, $data['device_name'] ?? 'mobile'), 'Registrasi berhasil.', 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || $user->status !== 'active') {
            throw new ApiException('Email atau kata sandi salah.', 401);
        }
        if ($user->business_id && $user->business?->status !== 'active') {
            throw new ApiException('Akun klinik ini sedang ditangguhkan. Hubungi pengelola platform.', 403);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        return ApiResponse::ok($this->session($user, $data['device_name'] ?? 'mobile'), 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::ok(null, 'Logout berhasil.');
    }

    public function sessions(Request $request)
    {
        $current = $request->user()->currentAccessToken()->id;

        return ApiResponse::ok($request->user()->tokens->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'last_used_at' => $t->last_used_at?->toIso8601String(), 'current' => $t->id === $current,
        ])->values());
    }

    public function revokeSession(Request $request, int $id)
    {
        $deleted = $request->user()->tokens()->whereKey($id)->delete();
        if (! $deleted) {
            throw new ApiException('Sesi tidak ditemukan.', 404);
        }

        return ApiResponse::ok(null, 'Sesi dicabut.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        // Respons selalu sama agar tidak membocorkan email yang terdaftar.
        return ApiResponse::ok(null, 'Jika email terdaftar, tautan reset telah dikirim.');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->save();
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw new ApiException('Token reset tidak valid atau kedaluwarsa.', 422);
        }

        return ApiResponse::ok(null, 'Kata sandi berhasil diubah.');
    }

    public function me(Request $request)
    {
        return ApiResponse::ok($request->user()->load('role')->toApi());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'unique:users,phone,'.$user->id],
            'locale' => ['sometimes', 'in:id,en'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['sometimes', 'confirmed', PasswordRule::min(8)],
        ]);
        $user->fill(collect($data)->only(['name', 'phone', 'locale', 'password'])->all())->save();

        return ApiResponse::ok($user->load('role')->toApi(), 'Profil diperbarui.');
    }

    private function session(User $user, string $device): array
    {
        $user->load('role');
        $token = $user->createToken($device, [$user->role?->name ?? 'customer'], now()->addDays(30));

        return ['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'user' => $user->toApi()];
    }
}
