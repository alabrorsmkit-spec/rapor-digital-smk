"use client";

import { Fragment, useState } from "react";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";
import { btnKecil, Chip, ErrorBox, Loading, warnaStatusKirim } from "@/components/ui";

interface BarisMonitoring {
  guru_mapel_kelas_id: number;
  mapel: string;
  guru: string;
  label_status: string;
  status_key: string;
  siswa_lengkap: number;
  total_siswa: number;
  siswa_belum_lengkap: { siswa_id: number; nama: string; alasan: string[] }[];
}

interface MonitoringResp {
  per_kelas: {
    kelas: { id: number; nama: string };
    ringkasan: { total_mapel: number; mapel_terkirim: number; persen: number; rapor_cetak_terkunci: boolean };
    daftar: BarisMonitoring[];
  }[];
}

const FILTER_STATUS = [
  { value: "", label: "Semua status" },
  { value: "belum_upload", label: "Belum Upload" },
  { value: "sebagian", label: "Sebagian" },
  { value: "lengkap_belum_dikirim", label: "Lengkap — Belum Dikirim" },
  { value: "sudah_upload", label: "Sudah Upload" },
];

export default function MonitoringPage() {
  const [status, setStatus] = useState("");
  const [terbuka, setTerbuka] = useState<number | null>(null);

  const { data, error, loading, reload } = useLoad<MonitoringResp>(() => {
    const q = status ? `?status=${status}` : "";
    return api.get(`/admin/monitoring${q}`);
  }, [status]);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <h2 className="text-lg font-semibold">Monitoring Pengiriman Nilai</h2>
        <select
          value={status}
          onChange={(e) => setStatus(e.target.value)}
          className="ml-auto rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        >
          {FILTER_STATUS.map((f) => (
            <option key={f.value} value={f.value}>
              {f.label}
            </option>
          ))}
        </select>
      </div>

      {loading ? (
        <Loading />
      ) : error || !data ? (
        <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />
      ) : (
        data.per_kelas.map((grup) => (
          <div key={grup.kelas.id} className="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div className="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3">
              <h3 className="font-semibold">{grup.kelas.nama}</h3>
              <Chip
                teks={`${grup.ringkasan.mapel_terkirim}/${grup.ringkasan.total_mapel} mapel terkirim (${grup.ringkasan.persen}%)`}
                warna={grup.ringkasan.persen === 100 ? "hijau" : "kuning"}
              />
              <Chip
                teks={grup.ringkasan.rapor_cetak_terkunci ? "Rapor terkunci" : "Rapor siap cetak"}
                warna={grup.ringkasan.rapor_cetak_terkunci ? "merah" : "hijau"}
              />
              <button
                className={`${btnKecil} ml-auto`}
                onClick={() => void api.download(`/admin/kelas/${grup.kelas.id}/leger.pdf`, `leger-${grup.kelas.nama.replace(/\s+/g, "-")}.pdf`)}
              >
                Unduh Leger (PDF)
              </button>
            </div>
            <table className="w-full text-sm">
              <tbody>
                {grup.daftar.map((b) => (
                  <Fragment key={b.guru_mapel_kelas_id}>
                    <tr className="border-b border-slate-50 last:border-0">
                      <td className="px-5 py-2.5 font-medium">{b.mapel}</td>
                      <td className="px-5 py-2.5 text-slate-600">{b.guru}</td>
                      <td className="px-5 py-2.5">
                        <Chip teks={b.label_status} warna={warnaStatusKirim(b.status_key)} />
                      </td>
                      <td className="px-5 py-2.5 text-slate-600">
                        {b.siswa_lengkap}/{b.total_siswa} siswa lengkap
                      </td>
                      <td className="px-5 py-2.5 text-right">
                        {b.siswa_belum_lengkap.length > 0 && (
                          <button
                            onClick={() => setTerbuka(terbuka === b.guru_mapel_kelas_id ? null : b.guru_mapel_kelas_id)}
                            className="font-medium text-indigo-700 hover:text-indigo-900 hover:underline"
                          >
                            {terbuka === b.guru_mapel_kelas_id ? "Tutup" : "Lihat yang belum"}
                          </button>
                        )}
                      </td>
                    </tr>
                    {terbuka === b.guru_mapel_kelas_id && (
                      <tr className="bg-slate-50">
                        <td colSpan={5} className="px-5 py-3">
                          <ul className="space-y-1 text-slate-700">
                            {b.siswa_belum_lengkap.map((s) => (
                              <li key={s.siswa_id}>
                                <span className="font-medium">{s.nama}</span> — {s.alasan.join("; ")}
                              </li>
                            ))}
                          </ul>
                        </td>
                      </tr>
                    )}
                  </Fragment>
                ))}
                {grup.daftar.length === 0 && (
                  <tr>
                    <td className="px-5 py-4 text-slate-500">Tidak ada pengampu pada filter ini.</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        ))
      )}
    </div>
  );
}
