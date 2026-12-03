<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserRole;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola akun admin dari UI (ala menu "Admin Aplikasi" RDM):
 * daftar akun ber-peran admin, tambah, ubah, reset password, hapus.
 * Penjaga: tidak bisa menghapus akun sendiri dan admin terakhir.
 */
class AkunAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $admins = User::whereHas('userRoles', fn ($q) => $q->where('role', UserRole::ADMIN))
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => $this->payload($u, $request->user()->id));

        return ApiResponse::success($admins);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'is_active' => true,
        ]);
        $user->assignRole(UserRole::ADMIN);

        return ApiResponse::success($this->payload($user, $request->user()->id), status: 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->pastikanAdmin($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $usernameBerubah = $data['username'] !== $user->username;
        $user->update([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'is_active' => $data['is_active'] ?? $user->is_active,
        ]);

        if ($usernameBerubah || ($data['is_active'] ?? true) === false) {
            $user->tokens()->delete();
        }

        return ApiResponse::success($this->payload($user, $request->user()->id));
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $this->pastikanAdmin($user);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return ApiResponse::success(['message' => 'Password akun admin berhasil direset.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->pastikanAdmin($user);

        if ($user->id === $request->user()->id) {
            return ApiResponse::error('Akun yang sedang dipakai tidak bisa dihapus.', [], 422);
        }

        $jumlahAdmin = User::whereHas('userRoles', fn ($q) => $q->where('role', UserRole::ADMIN))->count();
        if ($jumlahAdmin <= 1) {
            return ApiResponse::error('Admin terakhir tidak bisa dihapus.', [], 422);
        }

        $user->tokens()->delete();
        $user->userRoles()->delete();
        $user->delete();

        return ApiResponse::success(['message' => 'Akun admin berhasil dihapus.']);
    }

    private function pastikanAdmin(User $user): void
    {
        abort_unless($user->hasRole(UserRole::ADMIN), 404);
    }

    private function payload(User $u, int $selfId): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'is_active' => $u->is_active,
            'is_self' => $u->id === $selfId,
            'dibuat_pada' => $u->created_at?->toIso8601String(),
        ];
    }
}
