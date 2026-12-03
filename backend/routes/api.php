<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\GuruController;
use App\Http\Controllers\Api\V1\Admin\GuruMapelKelasController;
use App\Http\Controllers\Api\V1\Admin\JurusanController;
use App\Http\Controllers\Api\V1\Admin\KelasController;
use App\Http\Controllers\Api\V1\Admin\MapelController;
use App\Http\Controllers\Api\V1\Admin\MonitoringController;
use App\Http\Controllers\Api\V1\Admin\SiswaController;
use App\Http\Controllers\Api\V1\Admin\TahunAjaranController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\KonteksLoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — semua rute di sini berada di bawah prefix /api/v1
| (diatur lewat apiPrefix di bootstrap/app.php).
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)->name('health');

// Publik — dropdown halaman login & login itu sendiri (Bab 8.1)
Route::get('/konteks-login', KonteksLoginController::class)->name('konteks-login');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

// Wajib token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::put('/auth/password', [AuthController::class, 'updatePassword'])->name('auth.password');
    Route::get('/profil', [\App\Http\Controllers\Api\V1\ProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [\App\Http\Controllers\Api\V1\ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/foto', [\App\Http\Controllers\Api\V1\ProfilController::class, 'updateFoto'])->name('profil.foto');
});

// Guru — penilaian (Bab 8, endpoint guru), hanya peran guru;
// pengampu guru lain dijawab 404 oleh GuruController::gmk().
Route::middleware(['auth:sanctum', 'role:guru'])->prefix('guru')->group(function () {
    Route::get('/kelas-anda', [\App\Http\Controllers\Api\V1\Guru\KelasAndaController::class, 'index'])->name('guru.kelas-anda');
    Route::get('/guru-mapel-kelas/{gmk}/perkembangan', [\App\Http\Controllers\Api\V1\Guru\PerkembanganController::class, 'index'])->name('guru.perkembangan');
    Route::get('/guru-mapel-kelas/{gmk}/daftar-nilai.pdf', [\App\Http\Controllers\Api\V1\Guru\DaftarNilaiController::class, 'pdf'])->name('guru.daftar-nilai.pdf');

    Route::get('/ekskul', [\App\Http\Controllers\Api\V1\Guru\EkskulController::class, 'index'])->name('guru.ekskul.index');
    Route::get('/ekskul/{pembinaId}/kelas', [\App\Http\Controllers\Api\V1\Guru\EkskulController::class, 'kelas'])->name('guru.ekskul.kelas');
    Route::get('/ekskul/{pembinaId}/kelas/{kelasId}/siswa', [\App\Http\Controllers\Api\V1\Guru\EkskulController::class, 'siswa'])->name('guru.ekskul.siswa');
    Route::put('/ekskul/{pembinaId}/kelas/{kelasId}/siswa/{siswaId}', [\App\Http\Controllers\Api\V1\Guru\EkskulController::class, 'siswaUpdate'])->name('guru.ekskul.siswa.update');
    Route::get('/pengingat', [\App\Http\Controllers\Api\V1\Guru\PengingatController::class, 'index'])->name('guru.pengingat');
    Route::get('/guru-mapel-kelas/{gmk}', [\App\Http\Controllers\Api\V1\Guru\KelasAndaController::class, 'show'])->name('guru.beranda-kelas');

    Route::get('/guru-mapel-kelas/{gmk}/bobot', [\App\Http\Controllers\Api\V1\Guru\BobotController::class, 'show'])->name('guru.bobot.show');
    Route::put('/guru-mapel-kelas/{gmk}/bobot', [\App\Http\Controllers\Api\V1\Guru\BobotController::class, 'update'])->name('guru.bobot.update');
    Route::get('/guru-mapel-kelas/{gmk}/predikat', [\App\Http\Controllers\Api\V1\Guru\PredikatController::class, 'show'])->name('guru.predikat.show');
    Route::put('/guru-mapel-kelas/{gmk}/predikat', [\App\Http\Controllers\Api\V1\Guru\PredikatController::class, 'update'])->name('guru.predikat.update');

    Route::get('/guru-mapel-kelas/{gmk}/tp', [\App\Http\Controllers\Api\V1\Guru\TpController::class, 'index'])->name('guru.tp.index');
    Route::post('/guru-mapel-kelas/{gmk}/tp', [\App\Http\Controllers\Api\V1\Guru\TpController::class, 'store'])->name('guru.tp.store');
    Route::put('/guru-mapel-kelas/{gmk}/tp/{tpId}', [\App\Http\Controllers\Api\V1\Guru\TpController::class, 'update'])->name('guru.tp.update');
    Route::delete('/guru-mapel-kelas/{gmk}/tp/{tpId}', [\App\Http\Controllers\Api\V1\Guru\TpController::class, 'destroy'])->name('guru.tp.destroy');

    Route::get('/guru-mapel-kelas/{gmk}/nilai-sumatif', [\App\Http\Controllers\Api\V1\Guru\NilaiController::class, 'sumatifIndex'])->name('guru.nilai-sumatif.index');
    Route::put('/guru-mapel-kelas/{gmk}/nilai-sumatif', [\App\Http\Controllers\Api\V1\Guru\NilaiController::class, 'sumatifUpdate'])->name('guru.nilai-sumatif.update');
    Route::get('/guru-mapel-kelas/{gmk}/nilai-sas', [\App\Http\Controllers\Api\V1\Guru\NilaiController::class, 'sasIndex'])->name('guru.nilai-sas.index');
    Route::put('/guru-mapel-kelas/{gmk}/nilai-sas', [\App\Http\Controllers\Api\V1\Guru\NilaiController::class, 'sasUpdate'])->name('guru.nilai-sas.update');

    Route::get('/guru-mapel-kelas/{gmk}/template', [\App\Http\Controllers\Api\V1\Guru\ExcelController::class, 'template'])->name('guru.excel.template');
    Route::post('/guru-mapel-kelas/{gmk}/upload', [\App\Http\Controllers\Api\V1\Guru\ExcelController::class, 'upload'])->name('guru.excel.upload');
    Route::get('/guru-mapel-kelas/{gmk}/export', [\App\Http\Controllers\Api\V1\Guru\ExcelController::class, 'export'])->name('guru.excel.export');

    Route::get('/guru-mapel-kelas/{gmk}/penilaian', [\App\Http\Controllers\Api\V1\Guru\PenilaianController::class, 'index'])->name('guru.penilaian');
    Route::put('/guru-mapel-kelas/{gmk}/penilaian/{siswaId}/capaian', [\App\Http\Controllers\Api\V1\Guru\PenilaianController::class, 'capaianUpdate'])->name('guru.penilaian.capaian');
    Route::post('/guru-mapel-kelas/{gmk}/penilaian/{siswaId}/capaian/regenerasi', [\App\Http\Controllers\Api\V1\Guru\PenilaianController::class, 'capaianRegenerasi'])->name('guru.penilaian.capaian.regenerasi');
    Route::post('/guru-mapel-kelas/{gmk}/kirim', [\App\Http\Controllers\Api\V1\Guru\PenilaianController::class, 'kirim'])->name('guru.kirim');
});

// Wali Kelas — pantau, rekap, catatan, kehadiran, rapor (Bab 8), hanya
// peran wali_kelas; kelas bukan walian dijawab 404 oleh WaliKelasController.
Route::middleware(['auth:sanctum', 'role:wali_kelas'])->prefix('wali-kelas')->group(function () {
    Route::get('/kelas-saya', [\App\Http\Controllers\Api\V1\WaliKelas\KelasSayaController::class, 'index'])->name('wali.kelas-saya');
    Route::get('/kelas/{kelasId}/monitoring', [\App\Http\Controllers\Api\V1\WaliKelas\KelasSayaController::class, 'monitoring'])->name('wali.monitoring');
    Route::post('/kelas/{kelasId}/pengingat/{gmkId}', [\App\Http\Controllers\Api\V1\WaliKelas\KelasSayaController::class, 'pengingat'])->name('wali.pengingat');

    Route::get('/kelas/{kelasId}/rekap', [\App\Http\Controllers\Api\V1\WaliKelas\RekapController::class, 'index'])->name('wali.rekap');

    Route::get('/kelas/{kelasId}/siswa/{siswaId}/catatan', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'catatanShow'])->name('wali.catatan.show');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/catatan', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'catatanUpdate'])->name('wali.catatan.update');
    Route::get('/kelas/{kelasId}/kehadiran', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'kehadiranIndex'])->name('wali.kehadiran.index');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/kehadiran', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'kehadiranShow'])->name('wali.kehadiran.show');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/kehadiran', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'kehadiranUpdate'])->name('wali.kehadiran.update');

    Route::get('/kelas/{kelasId}/siswa/{siswaId}/kokurikuler', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'kokurikulerShow'])->name('wali.kokurikuler.show');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/kokurikuler', [\App\Http\Controllers\Api\V1\WaliKelas\CatatanKehadiranController::class, 'kokurikulerUpdate'])->name('wali.kokurikuler.update');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/ekstrakurikuler', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'ekstrakurikulerIndex'])->name('wali.ekstrakurikuler.index');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/ekstrakurikuler', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'ekstrakurikulerUpdate'])->name('wali.ekstrakurikuler.update');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/pkl', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'pklShow'])->name('wali.pkl.show');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/pkl', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'pklUpdate'])->name('wali.pkl.update');
    Route::delete('/kelas/{kelasId}/siswa/{siswaId}/pkl', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'pklDestroy'])->name('wali.pkl.destroy');

    Route::get('/kelas/{kelasId}/siswa/{siswaId}/prestasi', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'prestasiIndex'])->name('wali.prestasi.index');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/prestasi', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'prestasiUpdate'])->name('wali.prestasi.update');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/keputusan', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'keputusanShow'])->name('wali.keputusan.show');
    Route::put('/kelas/{kelasId}/siswa/{siswaId}/keputusan', [\App\Http\Controllers\Api\V1\WaliKelas\PelengkapRaporController::class, 'keputusanUpdate'])->name('wali.keputusan.update');

    Route::get('/kelas/{kelasId}/leger.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'legerPdf'])->name('wali.leger.pdf');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/identitas.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'identitasPdf'])->name('wali.identitas.pdf');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/sampul.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'sampulPdf'])->name('wali.sampul.pdf');
    Route::get('/kelas/{kelasId}/sampul.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'sampulMassalPdf'])->name('wali.sampul.pdf-massal');

    Route::get('/kelas/{kelasId}/siswa/{siswaId}/rapor', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'preview'])->name('wali.rapor.preview');
    Route::get('/kelas/{kelasId}/siswa/{siswaId}/rapor.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'pdf'])->name('wali.rapor.pdf');
    Route::get('/kelas/{kelasId}/rapor.pdf', [\App\Http\Controllers\Api\V1\WaliKelas\RaporController::class, 'pdfMassal'])->name('wali.rapor.pdf-massal');
});

// Admin — data master & pengaturan (Bab 8.2), hanya peran admin
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('admin.dashboard');
    Route::get('/monitoring', MonitoringController::class)->name('admin.monitoring');
    Route::get('/audit-log', [\App\Http\Controllers\Api\V1\Admin\AuditLogController::class, 'index'])->name('admin.audit-log');
    Route::get('/aktivitas', [\App\Http\Controllers\Api\V1\Admin\AktivitasController::class, 'index'])->name('admin.aktivitas');
    Route::apiResource('akun-admin', \App\Http\Controllers\Api\V1\Admin\AkunAdminController::class)
        ->parameters(['akun-admin' => 'user'])
        ->only(['index', 'store', 'update', 'destroy']);
    Route::post('/akun-admin/{user}/reset-password', [\App\Http\Controllers\Api\V1\Admin\AkunAdminController::class, 'resetPassword'])->name('admin.akun-admin.reset');
    Route::get('/pengaturan', [\App\Http\Controllers\Api\V1\Admin\PengaturanController::class, 'index'])->name('admin.pengaturan.index');
    Route::put('/pengaturan', [\App\Http\Controllers\Api\V1\Admin\PengaturanController::class, 'update'])->name('admin.pengaturan.update');
    Route::apiResource('pembina-ekskul', \App\Http\Controllers\Api\V1\Admin\PembinaEkskulController::class)
        ->parameters(['pembina-ekskul' => 'pembinaEkskul']);
    Route::get('/kelas/{kelasId}/leger.pdf', [\App\Http\Controllers\Api\V1\Admin\LegerController::class, 'pdf'])->name('admin.leger.pdf');

    Route::apiResource('tahun-ajaran', TahunAjaranController::class);
    Route::post('/tahun-ajaran/{tahun_ajaran}/aktifkan', [TahunAjaranController::class, 'aktifkan'])
        ->name('tahun-ajaran.aktifkan');

    Route::apiResource('jurusan', JurusanController::class);
    Route::apiResource('mapel', MapelController::class);

    // Excel siswa didaftarkan SEBELUM resource agar /siswa/template
    // tidak tertangkap sebagai /siswa/{siswa}.
    Route::get('/siswa/template', [\App\Http\Controllers\Api\V1\Admin\SiswaExcelController::class, 'template'])->name('admin.siswa.template');
    Route::post('/siswa/import', [\App\Http\Controllers\Api\V1\Admin\SiswaExcelController::class, 'import'])->name('admin.siswa.import');
    Route::get('/siswa/export', [\App\Http\Controllers\Api\V1\Admin\SiswaExcelController::class, 'export'])->name('admin.siswa.export');
    Route::apiResource('siswa', SiswaController::class);

    Route::apiResource('guru', GuruController::class);
    Route::post('/guru/{guru}/reset-password', [GuruController::class, 'resetPassword'])
        ->name('guru.reset-password');

    // Parameter dinamai eksplisit: singularisasi bawaan Laravel mengubah
    // "kelas" menjadi "kela" dan merusak implicit model binding.
    Route::apiResource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);
    Route::put('/kelas/{kelas}/wali-kelas', [KelasController::class, 'waliKelas'])
        ->name('kelas.wali-kelas');
    Route::get('/kelas/{kelas}/siswa', [KelasController::class, 'siswaIndex'])->name('kelas.siswa.index');
    Route::post('/kelas/{kelas}/siswa', [KelasController::class, 'siswaStore'])->name('kelas.siswa.store');
    Route::delete('/kelas/{kelas}/siswa/{siswaId}', [KelasController::class, 'siswaDestroy'])->name('kelas.siswa.destroy');

    Route::apiResource('guru-mapel-kelas', GuruMapelKelasController::class)
        ->parameters(['guru-mapel-kelas' => 'guru_mapel_kelas']);
    Route::post('/guru-mapel-kelas/{guru_mapel_kelas}/reopen', [GuruMapelKelasController::class, 'reopen'])
        ->name('guru-mapel-kelas.reopen');
    Route::post('/guru-mapel-kelas/{guru_mapel_kelas}/pengingat', [GuruMapelKelasController::class, 'pengingat'])
        ->name('guru-mapel-kelas.pengingat');
});
