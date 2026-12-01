<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\UserRole;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD kelas/rombel per tahun ajaran (Bab 4.2 & 8.2).
 * Nama kelas dihasilkan aplikasi: "<Romawi> <Kode Jurusan> <nomor rombel>".
 */
class KelasController extends Controller
{
    private const ROMAWI = [10 => 'X', 11 => 'XI', 12 => 'XII'];

    public function index(Request $request): JsonResponse
    {
        $query = Kelas::query()->with(['jurusan', 'waliKelas'])->orderBy('tingkat')->orderBy('nomor_rombel');

        if ($ta = $request->query('tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $ta);
        }
        if ($search = $request->query('search')) {
            $query->where('nama', 'like', "%{$search}%");
        }

        return ApiResponse::paginated($query->paginate(min((int) $request->query('per_page', 20), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', Rule::exists('tahun_ajaran', 'id')],
            'jurusan_id' => ['required', Rule::exists('jurusan', 'id')],
            'tingkat' => ['required', Rule::in([10, 11, 12])],
            'nomor_rombel' => ['required', 'integer', 'min:1'],
            'wali_kelas_id' => ['nullable', Rule::exists('guru', 'id')],
            'kurikulum' => ['nullable', 'string', 'max:30'],
        ]);

        $duplikat = Kelas::where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('jurusan_id', $data['jurusan_id'])
            ->where('tingkat', $data['tingkat'])
            ->where('nomor_rombel', $data['nomor_rombel'])
            ->exists();

        if ($duplikat) {
            return ApiResponse::error('Kelas dengan kombinasi tahun ajaran, jurusan, tingkat, dan nomor rombel ini sudah ada.', ['nomor_rombel' => ['Kombinasi kelas duplikat.']], 422);
        }

        $jurusan = \App\Models\Jurusan::findOrFail($data['jurusan_id']);
        $data['nama'] = self::ROMAWI[$data['tingkat']].' '.$jurusan->kode.' '.$data['nomor_rombel'];
        $data['kurikulum'] = $data['kurikulum'] ?? 'Kurikulum Merdeka';

        $kelas = Kelas::create($data);

        if ($kelas->wali_kelas_id) {
            $this->beriPeranWaliKelas($kelas);
        }

        return ApiResponse::success($kelas->load(['jurusan', 'waliKelas']), [], 201);
    }

    public function show(Kelas $kelas): JsonResponse
    {
        return ApiResponse::success($kelas->load(['jurusan', 'waliKelas', 'tahunAjaran']));
    }

    public function update(Request $request, Kelas $kelas): JsonResponse
    {
        $data = $request->validate([
            'tingkat' => ['sometimes', Rule::in([10, 11, 12])],
            'nomor_rombel' => ['sometimes', 'integer', 'min:1'],
            'kurikulum' => ['nullable', 'string', 'max:30'],
        ]);

        $kelas->update($data);
        $kelas->nama = self::ROMAWI[$kelas->tingkat].' '.$kelas->jurusan->kode.' '.$kelas->nomor_rombel;
        $kelas->save();

        return ApiResponse::success($kelas->load(['jurusan', 'waliKelas']));
    }

    public function destroy(Kelas $kelas): JsonResponse
    {
        $kelas->delete(); // soft delete

        return ApiResponse::success(['deleted' => true]);
    }

    /**
     * PUT /admin/kelas/{id}/wali-kelas — tetapkan / lepas wali kelas.
     * Sekaligus memberi peran wali_kelas pada akun guru itu (Bab 8.2).
     */
    public function waliKelas(Request $request, Kelas $kelas): JsonResponse
    {
        $data = $request->validate([
            'guru_id' => ['nullable', Rule::exists('guru', 'id')],
        ]);

        $kelas->update(['wali_kelas_id' => $data['guru_id']]);

        $peranDiberikan = false;
        if ($data['guru_id']) {
            $peranDiberikan = $this->beriPeranWaliKelas($kelas);
        }

        return ApiResponse::success([
            'kelas' => $kelas->load(['jurusan', 'waliKelas']),
            'peran_wali_kelas_diberikan' => $peranDiberikan,
        ]);
    }

    /** GET /admin/kelas/{id}/siswa — anggota rombel. */
    public function siswaIndex(Kelas $kelas): JsonResponse
    {
        $anggota = KelasSiswa::with('siswa')
            ->where('kelas_id', $kelas->id)
            ->get()
            ->sortBy(fn ($ks) => $ks->siswa->nama)
            ->values()
            ->map(fn ($ks) => [
                'kelas_siswa_id' => $ks->id,
                'siswa_id' => $ks->siswa_id,
                'nis' => $ks->siswa->nis,
                'nisn' => $ks->siswa->nisn,
                'nama' => $ks->siswa->nama,
                'jenis_kelamin' => $ks->siswa->jenis_kelamin,
                'status' => $ks->status,
            ]);

        return ApiResponse::success($anggota, ['total' => $anggota->count()]);
    }

    /** POST /admin/kelas/{id}/siswa — masukkan siswa ke rombel. */
    public function siswaStore(Request $request, Kelas $kelas): JsonResponse
    {
        $data = $request->validate([
            'siswa_id' => ['required', Rule::exists('siswa', 'id')],
            'status' => ['sometimes', Rule::in(['aktif', 'pindah', 'keluar', 'lulus'])],
        ]);

        $sudahAda = KelasSiswa::where('kelas_id', $kelas->id)->where('siswa_id', $data['siswa_id'])->exists();
        if ($sudahAda) {
            return ApiResponse::error('Siswa ini sudah menjadi anggota kelas tersebut.', ['siswa_id' => ['Sudah terdaftar di kelas ini.']], 422);
        }

        $ks = KelasSiswa::create([
            'kelas_id' => $kelas->id,
            'siswa_id' => $data['siswa_id'],
            'status' => $data['status'] ?? 'aktif',
        ]);

        return ApiResponse::success($ks->load('siswa'), [], 201);
    }

    /** DELETE /admin/kelas/{id}/siswa/{siswaId} — keluarkan dari rombel. */
    public function siswaDestroy(Kelas $kelas, int $siswaId): JsonResponse
    {
        $terhapus = KelasSiswa::where('kelas_id', $kelas->id)->where('siswa_id', $siswaId)->delete();

        if (! $terhapus) {
            return ApiResponse::error('Siswa tidak ditemukan di kelas ini.', [], 404);
        }

        return ApiResponse::success(['deleted' => true]);
    }

    private function beriPeranWaliKelas(Kelas $kelas): bool
    {
        $user = $kelas->waliKelas?->user;

        if (! $user) {
            return false;
        }

        $user->userRoles()->firstOrCreate(['role' => UserRole::WALI_KELAS]);

        return true;
    }
}
