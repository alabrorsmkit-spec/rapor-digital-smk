<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\GuruMapelKelas;
use App\Models\Kelas;
use App\Models\Pengingat;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CRUD pengampu (Bab 4.3 & 8.2) + reopen nilai terkirim + kirim pengingat.
 * tahun_ajaran_id selalu diturunkan dari kelasnya.
 */
class GuruMapelKelasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = GuruMapelKelas::query()->with(['guru', 'mapel', 'kelas'])->orderBy('id');

        foreach (['guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'status_kirim'] as $f) {
            if ($v = $request->query($f)) {
                $query->where($f, $v);
            }
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'guru_id' => ['required', Rule::exists('guru', 'id')],
            'mapel_id' => ['required', Rule::exists('mapel', 'id')],
            'kelas_id' => ['required', Rule::exists('kelas', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'jam_per_minggu' => ['sometimes', 'integer', 'min:1'],
            'bobot_sumatif' => ['sometimes', 'integer', 'min:0'],
            'bobot_sas' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (($data['bobot_sumatif'] ?? 1) + ($data['bobot_sas'] ?? 1) <= 0) {
            return ApiResponse::error('Total bobot tidak boleh nol.', ['bobot_sumatif' => ['Bobot Sumatif dan SAS tidak boleh keduanya 0.']], 422);
        }

        $kelas = Kelas::findOrFail($data['kelas_id']);
        $data['tahun_ajaran_id'] = $kelas->tahun_ajaran_id;

        $duplikat = GuruMapelKelas::where('guru_id', $data['guru_id'])
            ->where('mapel_id', $data['mapel_id'])
            ->where('kelas_id', $data['kelas_id'])
            ->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('semester', $data['semester'])
            ->exists();

        if ($duplikat) {
            return ApiResponse::error('Pengampu ini sudah terdaftar (guru + mapel + kelas + semester yang sama).', ['guru_id' => ['Pengampu duplikat.']], 422);
        }

        $gmk = GuruMapelKelas::create($data + ['status_kirim' => 'draft']);

        return ApiResponse::success($gmk->load(['guru', 'mapel', 'kelas']), [], 201);
    }

    public function show(GuruMapelKelas $guruMapelKelas): JsonResponse
    {
        return ApiResponse::success($guruMapelKelas->load(['guru', 'mapel', 'kelas']));
    }

    public function update(Request $request, GuruMapelKelas $guruMapelKelas): JsonResponse
    {
        $data = $request->validate([
            'jam_per_minggu' => ['sometimes', 'integer', 'min:1'],
            'bobot_sumatif' => ['sometimes', 'integer', 'min:0'],
            'bobot_sas' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($guruMapelKelas->status_kirim === 'terkirim' && $data !== []) {
            return ApiResponse::error('Pengampu ini sudah terkirim dan terkunci. Minta admin membuka kembali (reopen) sebelum mengubah.', [], 423);
        }

        $sumatif = $data['bobot_sumatif'] ?? $guruMapelKelas->bobot_sumatif;
        $sas = $data['bobot_sas'] ?? $guruMapelKelas->bobot_sas;
        if ($sumatif + $sas <= 0) {
            return ApiResponse::error('Total bobot tidak boleh nol.', ['bobot_sumatif' => ['Bobot Sumatif dan SAS tidak boleh keduanya 0.']], 422);
        }

        $guruMapelKelas->update($data);

        return ApiResponse::success($guruMapelKelas->load(['guru', 'mapel', 'kelas']));
    }

    public function destroy(GuruMapelKelas $guruMapelKelas): JsonResponse
    {
        $guruMapelKelas->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    /**
     * POST /admin/guru-mapel-kelas/{id}/reopen — hanya admin, alasan wajib.
     * Status kembali draft, dikirim_* dikosongkan, dicatat di audit_log (Bab 6.1).
     */
    public function reopen(Request $request, GuruMapelKelas $guruMapelKelas): JsonResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        if ($guruMapelKelas->status_kirim !== 'terkirim') {
            return ApiResponse::error('Pengampu ini belum terkirim, tidak perlu dibuka kembali.', [], 422);
        }

        DB::transaction(function () use ($request, $guruMapelKelas, $data) {
            $guruMapelKelas->update([
                'status_kirim' => 'draft',
                'dikirim_pada' => null,
                'dikirim_oleh' => null,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'nilai.reopen',
                'entitas' => 'guru_mapel_kelas',
                'entitas_id' => $guruMapelKelas->id,
                'detail' => ['alasan' => $data['alasan']],
            ]);
        });

        return ApiResponse::success($guruMapelKelas->fresh());
    }

    /** POST /admin/guru-mapel-kelas/{id}/pengingat — pengingat dalam aplikasi ke guru. */
    public function pengingat(Request $request, GuruMapelKelas $guruMapelKelas): JsonResponse
    {
        $data = $request->validate([
            'pesan' => ['nullable', 'string', 'max:500'],
        ]);

        $pengingat = Pengingat::create([
            'guru_mapel_kelas_id' => $guruMapelKelas->id,
            'dari_user_id' => $request->user()->id,
            'ke_guru_id' => $guruMapelKelas->guru_id,
            'pesan' => $data['pesan'] ?? null,
            'kanal' => 'aplikasi',
        ]);

        return ApiResponse::success($pengingat, [], 201);
    }
}
