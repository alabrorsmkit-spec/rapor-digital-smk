<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Profil pengguna (Bab 8.1): lihat & ubah data diri, unggah foto.
 * Untuk akun guru, data kepegawaian (NIP, TTL, pendidikan) ikut diubah
 * pada tabel guru; NUPTK tidak dapat diubah (identitas & username login).
 */
class ProfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success($this->payload($request));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $guru = $user->guru;

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'nama' => ['sometimes', 'string', 'max:120'],
            'nip' => ['sometimes', 'nullable', 'string', 'max:25', Rule::unique('guru', 'nip')->ignore($guru?->id)],
            'tempat_lahir' => ['sometimes', 'nullable', 'string', 'max:60'],
            'tanggal_lahir' => ['sometimes', 'nullable', 'date'],
            'pendidikan_terakhir' => ['sometimes', 'nullable', 'string', 'max:60'],
            'jenis_kelamin' => ['sometimes', Rule::in(['L', 'P'])],
        ]);

        $userData = array_filter(
            ['name' => $validated['name'] ?? null, 'email' => $validated['email'] ?? null],
            fn ($v) => $v !== null,
        );
        // Nama tampilan akun mengikuti nama guru bila diubah dari profil guru.
        if ($guru && isset($validated['nama'])) {
            $userData['name'] = $validated['nama'];
        }
        if ($userData) {
            $user->update($userData);
        }

        if ($guru) {
            $guruData = array_intersect_key($validated, array_flip([
                'nama', 'nip', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'jenis_kelamin',
            ]));
            if ($guruData) {
                $guru->update($guruData);
            }
        }

        $user->refresh();

        return ApiResponse::success($this->payload($request));
    }

    public function updateFoto(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $path = $request->file('foto')->store('foto-profil', 'public');
        $user->update(['foto_profil' => $path]);

        return ApiResponse::success([
            'foto_url' => Storage::disk('public')->url($path),
        ]);
    }

    private function payload(Request $request): array
    {
        $user = $request->user()->loadMissing('guru');
        $guru = $user->guru;

        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roleNames(),
            'foto_url' => $user->foto_profil ? Storage::disk('public')->url($user->foto_profil) : null,
            'guru' => $guru ? [
                'id' => $guru->id,
                'nama' => $guru->nama,
                'nuptk' => $guru->nuptk,
                'nip' => $guru->nip,
                'tempat_lahir' => $guru->tempat_lahir,
                'tanggal_lahir' => $guru->tanggal_lahir?->format('Y-m-d'),
                'pendidikan_terakhir' => $guru->pendidikan_terakhir,
                'jenis_kelamin' => $guru->jenis_kelamin,
            ] : null,
        ];
    }
}
