<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Services\RaporService;
use App\Support\Konteks;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Cetak leger kelas untuk admin (arsip TU) pada konteks tahun ajaran +
 * semester aktif. Berbeda dari wali kelas, admin tidak terkena kunci
 * cetak — leger boleh dicetak kapan pun untuk keperluan pemantauan.
 */
class LegerController extends Controller
{
    public function pdf(Request $request, int $kelasId, RaporService $raporService)
    {
        try {
            $konteks = Konteks::fromRequest($request);

            $kelas = Kelas::where('tahun_ajaran_id', $konteks['tahun_ajaran_id'])->findOrFail($kelasId);
            $leger = $raporService->dataLeger($kelas, $konteks['semester']);
            $namaFile = 'leger-'.preg_replace('/[^A-Za-z0-9]+/', '-', $kelas->nama).'.pdf';

            return Pdf::loadView('leger', ['leger' => $leger])->setPaper('a4', 'landscape')->download($namaFile);
        } catch (\Throwable $e) {
            // SEMENTARA (diagnosis 500 produksi): kembalikan pesan error asli.
            return \App\Support\ApiResponse::error(
                'DEBUG-LEGER: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine(),
                [],
                500,
            );
        }
    }
}
