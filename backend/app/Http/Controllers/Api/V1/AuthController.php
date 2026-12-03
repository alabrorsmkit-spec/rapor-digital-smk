<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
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
            LogAktivitas::catat($user, $validated['username'], 'login', false, $request->ip());

            return ApiResponse::error(
                'Username atau password salah.',
                ['username' => ['Kredensial tidak cocok dengan data kami.']],
                401,
            );
        }

        if (! $user->is_active) {
            LogAktivitas::catat($user, $validated['username'], 'login', false, $request->ip());

            return ApiResponse::error(
                'Akun ini nonaktif. Hubungi admin sekolah.',
                ['username' => ['Akun nonaktif.']],
                403,
            );
        }

        LogAktivitas::catat($user, $validated['username'], 'login', true, $request->ip());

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

    /**
     * PUT /auth/password — ganti password sendiri (Bab 8.1).
     * Password lama wajib benar; token lain dicabut, token saat ini dipertahankan.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $user = $request->user();

        if (! \Illuminate\Support\Facades\Hash::check($validated['password_lama'], $user->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password_lama' => ['Password lama tidak sesuai.'],
            ]);
        }

        $user->update(['password' => $validated['password_baru']]);

        $tokenSaatIni = $user->currentAccessToken()?->id;
        $user->tokens()->when($tokenSaatIni, fn ($q) => $q->where('id', '!=', $tokenSaatIni))->delete();

        return ApiResponse::success(['message' => 'Password berhasil diganti.']);
    }

    public function logout(Request $request): JsonResponse
    {
        LogAktivitas::catat($request->user(), $request->user()->username, 'logout', true, $request->ip());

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
            'foto_url' => $user->foto_profil ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) : null,
            'guru' => $user->guru ? [
                'id' => $user->guru->id,
                'nama' => $user->guru->nama,
                'nik' => $user->guru->nik,
            ] : null,
        ];
    }
}
