<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Konteks Tahun Ajaran + Semester dari header (Bab 2 & 8).
 * Endpoint nilai, monitoring, dan dashboard wajib membawa konteks;
 * tanpa konteks yang valid server menolak 422.
 */
class Konteks
{
    /**
     * @return array{tahun_ajaran_id: int, semester: string}
     *
     * @throws ValidationException
     */
    public static function fromRequest(Request $request): array
    {
        $data = [
            'tahun_ajaran_id' => $request->header('X-Tahun-Ajaran-Id'),
            'semester' => $request->header('X-Semester'),
        ];

        $validator = validator($data, [
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajaran', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ], [
            'tahun_ajaran_id.required' => 'Header X-Tahun-Ajaran-Id wajib dikirim.',
            'semester.required' => 'Header X-Semester wajib dikirim.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return [
            'tahun_ajaran_id' => (int) $data['tahun_ajaran_id'],
            'semester' => $data['semester'],
        ];
    }
}
