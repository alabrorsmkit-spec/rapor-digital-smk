<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Autentikasi Sanctum + konteks Tahun Ajaran & Semester (Bab 2 & 8.1).
 * Konteks dipilih saat login, disimpan frontend, dan dikirim kembali
 * lewat header X-Tahun-Ajaran-Id + X-Semester pada endpoint nilai/rapor.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajaran', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);

        $user = User::where('username', $validated['username'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error(
                'Username atau password salah.',
                ['username' => ['Kredensial tidak cocok dengan data kami.']],
                401,
            );
        }

        if (! $user->is_active) {
            return ApiResponse::error(
                'Akun ini nonaktif. Hubungi admin sekolah.',
                ['username' => ['Akun nonaktif.']],
                403,
            );
        }

        $token = $user->createToken('auth-token')->plainTextToken;
        $ta = TahunAjaran::find($validated['tahun_ajaran_id']);

        return ApiResponse::success([
            'token' => $token,
            'user' => $this->userPayload($user),
            'roles' => $user->roleNames(),
            'konteks' => [
                'tahun_ajaran_id' => $ta->id,
                'tahun_ajaran' => $ta->nama,
                'semester' => $validated['semester'],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success([
            'user' => $this->userPayload($user),
            'roles' => $user->roleNames(),
            'konteks' => [
                'tahun_ajaran_id' => $request->header('X-Tahun-Ajaran-Id')
                    ? (int) $request->header('X-Tahun-Ajaran-Id')
                    : null,
                'semester' => $request->header('X-Semester'),
            ],
        ]);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('guru');

        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'guru_id' => $user->guru_id,
            'guru' => $user->guru ? [
                'id' => $user->guru->id,
                'nama' => $user->guru->nama,
                'nuptk' => $user->guru->nuptk,
            ] : null,
        ];
    }
}
