<?php

namespace App\Http\Controllers\Api\V1\Guru;

use App\Models\Pengaturan;
use App\Models\TpLingkupMateri;
use App\Services\HitungNilaiRapor;
use App\Support\ApiResponse;
use App\Support\SanitasiHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD TP / Lingkup Materi per pengampu.
 * ringkasan_html dari Quill disanitasi server; ringkasan_plain diturunkan (Bab 7.3).
 */
class TpController extends GuruController
{
    public function index(Request $request, int $gmk): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        return ApiResponse::success(
            $pengampu->tpLingkupMateri->map(fn (TpLingkupMateri $tp) => $this->payload($tp))
        );
    }

    public function store(Request $request, int $gmk, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $data = $request->validate([
            'urutan' => ['required', 'integer', 'min:1'],
            'ringkasan_html' => ['required', 'string', 'max:5000'],
            'batas_ketercapaian' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        $duplikat = TpLingkupMateri::where('guru_mapel_kelas_id', $pengampu->id)
            ->where('urutan', $data['urutan'])->exists();
        if ($duplikat) {
            return ApiResponse::error('TP dengan urutan ini sudah ada pada pengampu tersebut.', ['urutan' => ['Urutan TP duplikat.']], 422);
        }

        $html = SanitasiHtml::bersihkan($data['ringkasan_html']);

        $tp = TpLingkupMateri::create([
            'guru_mapel_kelas_id' => $pengampu->id,
            'urutan' => $data['urutan'],
            'ringkasan_html' => $html,
            'ringkasan_plain' => SanitasiHtml::kePlain($html),
            'batas_ketercapaian' => $data['batas_ketercapaian'] ?? (float) Pengaturan::ambil('batas_ketercapaian_bawaan', 75),
        ]);

        $hitung->hitungSemua($pengampu);

        return ApiResponse::success($this->payload($tp), [], 201);
    }

    public function update(Request $request, int $gmk, int $tpId, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $tp = $pengampu->tpLingkupMateri()->findOrFail($tpId);

        $data = $request->validate([
            'ringkasan_html' => ['sometimes', 'string', 'max:5000'],
            'batas_ketercapaian' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ]);

        if (isset($data['ringkasan_html'])) {
            $html = SanitasiHtml::bersihkan($data['ringkasan_html']);
            $tp->ringkasan_html = $html;
            $tp->ringkasan_plain = SanitasiHtml::kePlain($html);
        }
        if (isset($data['batas_ketercapaian'])) {
            $tp->batas_ketercapaian = $data['batas_ketercapaian'];
        }
        $tp->save();

        // Batas/ringkasan berubah → capaian otomatis bisa berubah.
        $hitung->hitungSemua($pengampu);

        return ApiResponse::success($this->payload($tp->fresh()));
    }

    public function destroy(Request $request, int $gmk, int $tpId, HitungNilaiRapor $hitung): JsonResponse
    {
        $pengampu = $this->gmk($request, $gmk);

        if ($resp = $this->tolakBilaTerkirim($pengampu)) {
            return $resp;
        }

        $tp = $pengampu->tpLingkupMateri()->findOrFail($tpId);
        $tp->delete(); // nilai_sumatif TP ini ikut terhapus (cascade)

        $hitung->hitungSemua($pengampu);

        return ApiResponse::success(['deleted' => true]);
    }

    private function payload(TpLingkupMateri $tp): array
    {
        return [
            'id' => $tp->id,
            'urutan' => $tp->urutan,
            'ringkasan_html' => $tp->ringkasan_html,
            'ringkasan_plain' => $tp->ringkasan_plain,
            'batas_ketercapaian' => (float) $tp->batas_ketercapaian,
        ];
    }
}
