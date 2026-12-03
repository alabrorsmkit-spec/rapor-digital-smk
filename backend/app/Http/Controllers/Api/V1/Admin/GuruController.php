<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use App\Models\UserRole;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * CRUD guru (Bab 8.2): membuat guru sekaligus membuat akun users
 * (username awal = NIK) dan memberi peran guru.
 */
class GuruController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Guru::query()->with('user')->orderBy('nama');

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%"));
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nik' => ['required', 'string', 'max:20', Rule::unique('guru', 'nik')],
            'nip' => ['nullable', 'string', 'max:25', Rule::unique('guru', 'nip')],
            'tempat_lahir' => ['nullable', 'string', 'max:60'],
            'tanggal_lahir' => ['nullable', 'date'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:60'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            // Akun login: username bawaan = NIK, password bawaan = NIK
            // (admin dapat menentukan lain lewat field ini).
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $guru = DB::transaction(function () use ($data) {
            $guru = Guru::create(collect($data)->except(['username', 'password'])->all());

            $user = User::create([
                'username' => $data['username'] ?? $data['nik'],
                'name' => $data['nama'],
                'password' => Hash::make($data['password'] ?? $data['nik']),
                'guru_id' => $guru->id,
                'is_active' => true,
            ]);
            $user->userRoles()->create(['role' => UserRole::GURU]);

            return $guru;
        });

        return ApiResponse::success($guru->load('user'), [], 201);
    }

    public function show(Guru $guru): JsonResponse
    {
        return ApiResponse::success($guru->load('user'));
    }

    public function update(Request $request, Guru $guru): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['sometimes', 'string', 'max:120'],
            'nik' => ['sometimes', 'string', 'max:20', Rule::unique('guru', 'nik')->ignore($guru->id)],
            'nip' => ['nullable', 'string', 'max:25', Rule::unique('guru', 'nip')->ignore($guru->id)],
            'tempat_lahir' => ['nullable', 'string', 'max:60'],
            'tanggal_lahir' => ['nullable', 'date'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:60'],
            'jenis_kelamin' => ['sometimes', Rule::in(['L', 'P'])],
        ]);

        $nikLama = $guru->nik;
        // Koreksi NIK ikut membetulkan username akun login — selama akun
        // masih memakai pola bawaan username = NIK lama. Username khusus
        // yang ditentukan admin saat pembuatan akun tidak diubah.
        $sinkronUsername = isset($data['nik']) && $data['nik'] !== $nikLama
            && $guru->user && $guru->user->username === $nikLama;

        if ($sinkronUsername && User::where('username', $data['nik'])->whereKeyNot($guru->user->id)->exists()) {
            return ApiResponse::error('NIK baru sudah dipakai sebagai username akun lain.', [
                'nik' => ['NIK baru sudah dipakai sebagai username akun lain.'],
            ], 422);
        }

        DB::transaction(function () use ($guru, $data, $sinkronUsername) {
            $guru->update($data);

            if ($sinkronUsername) {
                $guru->user->update(['username' => $data['nik']]);
                $guru->user->tokens()->delete(); // paksa login ulang dengan username baru
            }
        });

        return ApiResponse::success($guru->load('user'));
    }

    public function destroy(Guru $guru): JsonResponse
    {
        DB::transaction(function () use ($guru) {
            $guru->user?->update(['is_active' => false]);
            $guru->delete(); // soft delete
        });

        return ApiResponse::success(['deleted' => true]);
    }

    /** POST /admin/guru/{id}/reset-password — nilai ditentukan admin (Bab 8.2). */
    public function resetPassword(Request $request, Guru $guru): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = $guru->user;

        if (! $user) {
            return ApiResponse::error('Guru ini belum memiliki akun login.', [], 422);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $user->tokens()->delete(); // paksa login ulang di semua perangkat

        return ApiResponse::success(['reset' => true, 'username' => $user->username]);
    }
}
