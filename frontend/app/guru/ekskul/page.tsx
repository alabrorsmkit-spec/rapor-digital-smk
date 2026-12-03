"use client";

import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnKecil, ErrorBox, Loading, PesanBox } from "@/components/ui";

interface Penugasan {
  id: number;
  kegiatan: string;
  tahun_ajaran_id: number;
}

interface KelasItem {
  id: number;
  nama: string;
}

interface SiswaResp {
  pembina: { id: number; kegiatan: string };
  kelas: { id: number; nama: string };
  daftar: { siswa_id: number; nama: string; ikut: boolean; keterangan: string | null }[];
}

export default function EkskulPembinaPage() {
  const aksi = useAksi();
  const { data: penugasan, error, loading } = useLoad<Penugasan[]>(() => api.get("/guru/ekskul"));
  const [pembinaId, setPembinaId] = useState<number | null>(null);
  const [kelasId, setKelasId] = useState<number | null>(null);

  useEffect(() => {
    if (penugasan && penugasan.length > 0 && pembinaId === null) {
      setPembinaId(penugasan[0].id);
    }
  }, [penugasan, pembinaId]);

  const { data: kelasResp } = useLoad<{ kelas: KelasItem[] }>(
    () => (pembinaId ? api.get(`/guru/ekskul/${pembinaId}/kelas`) : Promise.resolve({ kelas: [] })),
    [pembinaId]
  );

  useEffect(() => {
    setKelasId(null);
  }, [pembinaId]);

  const { data: siswaResp, reload: muatSiswa } = useLoad<SiswaResp | null>(
    () =>
      pembinaId && kelasId
        ? api.get(`/guru/ekskul/${pembinaId}/kelas/${kelasId}/siswa`)
        : Promise.resolve(null),
    [pembinaId, kelasId]
  );

  const [draf, setDraf] = useState<Record<number, { ikut: boolean; keterangan: string }>>({});
  useEffect(() => {
    if (siswaResp) {
      setDraf(
        Object.fromEntries(
          siswaResp.daftar.map((s) => [s.siswa_id, { ikut: s.ikut, keterangan: s.keterangan ?? "" }])
        )
      );
    }
  }, [siswaResp]);

  async function simpanSiswa(siswaId: number) {
    if (!pembinaId || !kelasId) return;
    const d = draf[siswaId];
    if (!d) return;
    const hasil = await aksi.jalankan(
      () =>
        api.put(`/guru/ekskul/${pembinaId}/kelas/${kelasId}/siswa/${siswaId}`, {
          ikut: d.ikut,
          keterangan: d.keterangan.trim() || null,
        }),
      "Tersimpan."
    );
    if (hasil !== null) void muatSiswa();
  }

  if (loading) return <Loading />;
  if (error) return <ErrorBox pesan={error} />;

  return (
    <div className="space-y-4">
      <div>
        <h2 className="text-lg font-semibold">Ekstrakurikuler — Panel Pembina</h2>
        <p className="text-sm text-slate-600">
          Tandai siswa yang mengikuti kegiatan binaan Anda dan isi keterangannya. Hasilnya tampil di rapor
          siswa lewat wali kelasnya.
        </p>
      </div>

      {!penugasan || penugasan.length === 0 ? (
        <div className="rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm">
          Anda belum ditugaskan sebagai pembina ekstrakurikuler pada tahun ajaran ini. Penugasan diatur oleh admin.
        </div>
      ) : (
        <>
          <div className="flex flex-wrap gap-3">
            <label className="block text-sm font-medium text-slate-700">
              Kegiatan
              <select
                value={pembinaId ?? ""}
                onChange={(e) => setPembinaId(Number(e.target.value))}
                className="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
              >
                {penugasan.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.kegiatan}
                  </option>
                ))}
              </select>
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Kelas
              <select
                value={kelasId ?? ""}
                onChange={(e) => setKelasId(e.target.value ? Number(e.target.value) : null)}
                className="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
              >
                <option value="">— pilih kelas —</option>
                {(kelasResp?.kelas ?? []).map((k) => (
                  <option key={k.id} value={k.id}>
                    {k.nama}
                  </option>
                ))}
              </select>
            </label>
          </div>

          <PesanBox pesan={aksi.pesan} />

          {kelasId === null ? (
            <p className="text-sm text-slate-500">Pilih kelas untuk melihat daftar siswanya.</p>
          ) : !siswaResp ? (
            <Loading />
          ) : (
            <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-slate-200 text-left text-slate-500">
                    <th className="px-4 py-3 font-medium">Siswa</th>
                    <th className="px-4 py-3 font-medium">Ikut</th>
                    <th className="px-4 py-3 font-medium">Keterangan</th>
                    <th className="px-4 py-3 font-medium">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {siswaResp.daftar.map((s) => {
                    const d = draf[s.siswa_id] ?? { ikut: false, keterangan: "" };
                    return (
                      <tr key={s.siswa_id} className="border-b border-slate-100 last:border-0">
                        <td className="whitespace-nowrap px-4 py-2.5 font-medium">{s.nama}</td>
                        <td className="px-4 py-2.5">
                          <input
                            type="checkbox"
                            checked={d.ikut}
                            onChange={(e) =>
                              setDraf((lama) => ({ ...lama, [s.siswa_id]: { ...d, ikut: e.target.checked } }))
                            }
                            className="h-4 w-4 accent-indigo-600"
                          />
                        </td>
                        <td className="px-4 py-2.5">
                          <input
                            value={d.keterangan}
                            disabled={!d.ikut}
                            onChange={(e) =>
                              setDraf((lama) => ({ ...lama, [s.siswa_id]: { ...d, keterangan: e.target.value } }))
                            }
                            placeholder="Capaian / keterangan kegiatan"
                            className="w-full min-w-52 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-indigo-500 disabled:bg-slate-50"
                          />
                        </td>
                        <td className="px-4 py-2.5">
                          <button onClick={() => void simpanSiswa(s.siswa_id)} disabled={aksi.sibuk} className={btnKecil}>
                            Simpan
                          </button>
                        </td>
                      </tr>
                    );
                  })}
                  {siswaResp.daftar.length === 0 && (
                    <tr>
                      <td colSpan={4} className="px-4 py-4 text-slate-500">
                        Kelas ini belum memiliki siswa aktif.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          )}
        </>
      )}
    </div>
  );
}
