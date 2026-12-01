"use client";

import { useParams } from "next/navigation";
import { useState } from "react";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import {
  btnBiru, btnKecil, btnNetral, btnPrimer, Chip, ErrorBox, Loading, Modal, PesanBox, warnaStatusKirim,
} from "@/components/ui";
import QuillEditor from "@/components/QuillEditor";

const TAB = ["Pantau Upload", "Rekap Nilai", "Siswa & Rapor"] as const;

export default function KelasWaliPage() {
  const params = useParams<{ kelasId: string }>();
  const kelasId = Number(params.kelasId);
  const [tab, setTab] = useState<(typeof TAB)[number]>("Pantau Upload");

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-1 rounded-2xl bg-white p-1.5 shadow-sm">
        {TAB.map((t) => (
          <button
            key={t}
            onClick={() => setTab(t)}
            className={`rounded-xl px-3 py-1.5 text-sm font-medium ${
              tab === t ? "bg-emerald-700 text-white" : "text-slate-600 hover:bg-slate-100"
            }`}
          >
            {t}
          </button>
        ))}
      </div>
      {tab === "Pantau Upload" && <TabMonitoring kelasId={kelasId} />}
      {tab === "Rekap Nilai" && <TabRekap kelasId={kelasId} />}
      {tab === "Siswa & Rapor" && <TabSiswa kelasId={kelasId} />}
    </div>
  );
}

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
  kelas: { id: number; nama: string };
  ringkasan: { total_mapel: number; mapel_terkirim: number; persen: number; rapor_cetak_terkunci: boolean };
  daftar: BarisMonitoring[];
}

function TabMonitoring({ kelasId }: { kelasId: number }) {
  const { data, error, loading, reload } = useLoad<MonitoringResp>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/monitoring`),
    [kelasId]
  );
  const aksi = useAksi();

  async function ingatkan(b: BarisMonitoring) {
    await aksi.jalankan(
      () => api.post(`/wali-kelas/kelas/${kelasId}/pengingat/${b.guru_mapel_kelas_id}`, {
        pesan: `Mohon nilai ${b.mapel} untuk kelas ini segera dilengkapi dan dikirim.`,
      }),
      `Pengingat terkirim ke ${b.guru} (${b.mapel}).`
    );
  }

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        <h2 className="text-lg font-semibold">{data.kelas.nama}</h2>
        <Chip
          teks={`${data.ringkasan.mapel_terkirim}/${data.ringkasan.total_mapel} mapel terkirim`}
          warna={data.ringkasan.persen === 100 ? "hijau" : "kuning"}
        />
        <Chip
          teks={data.ringkasan.rapor_cetak_terkunci ? "Rapor terkunci" : "Rapor siap cetak"}
          warna={data.ringkasan.rapor_cetak_terkunci ? "merah" : "hijau"}
        />
      </div>
      <PesanBox pesan={aksi.pesan} />
      <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">Mata Pelajaran</th>
              <th className="px-4 py-3 font-medium">Guru</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium">Kelengkapan</th>
              <th className="px-4 py-3 font-medium">Yang Belum</th>
              <th className="px-4 py-3 font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {data.daftar.map((b) => (
              <tr key={b.guru_mapel_kelas_id} className="border-b border-slate-100 align-top last:border-0">
                <td className="px-4 py-2.5 font-medium">{b.mapel}</td>
                <td className="px-4 py-2.5">{b.guru}</td>
                <td className="px-4 py-2.5">
                  <Chip teks={b.label_status} warna={warnaStatusKirim(b.status_key)} />
                </td>
                <td className="px-4 py-2.5">
                  {b.siswa_lengkap}/{b.total_siswa} siswa
                </td>
                <td className="max-w-xs px-4 py-2.5 text-slate-600">
                  {b.siswa_belum_lengkap.length === 0
                    ? "—"
                    : b.siswa_belum_lengkap.map((s) => `${s.nama} (${s.alasan.join("; ")})`).join(", ")}
                </td>
                <td className="px-4 py-2.5">
                  {b.status_key !== "sudah_upload" && (
                    <button onClick={() => void ingatkan(b)} disabled={aksi.sibuk} className={btnKecil}>
                      Kirim Pengingat
                    </button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}

interface RekapResp {
  kelas: { id: number; nama: string };
  kolom_mapel: { guru_mapel_kelas_id: number; mapel: string; guru: string; status_kirim: string }[];
  baris: {
    siswa_id: number;
    nisn: string;
    nama: string;
    nilai: Record<string, { nilai_rapor: number | null; status: string }>;
  }[];
}

function TabRekap({ kelasId }: { kelasId: number }) {
  const { data, error, loading, reload } = useLoad<RekapResp>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/rekap`),
    [kelasId]
  );

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
      <table className="w-full text-sm">
        <thead>
          <tr className="border-b border-slate-200 text-left text-slate-500">
            <th className="px-4 py-3 font-medium">Siswa</th>
            {data.kolom_mapel.map((k) => (
              <th key={k.guru_mapel_kelas_id} className="px-4 py-3 font-medium">
                {k.mapel}
                <span className="block text-xs font-normal text-slate-400">{k.guru}</span>
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {data.baris.map((b) => (
            <tr key={b.siswa_id} className="border-b border-slate-100 last:border-0">
              <td className="whitespace-nowrap px-4 py-2.5 font-medium">{b.nama}</td>
              {data.kolom_mapel.map((k) => {
                const sel = b.nilai[String(k.guru_mapel_kelas_id)];
                return (
                  <td key={k.guru_mapel_kelas_id} className="px-4 py-2.5">
                    {sel?.nilai_rapor === null || sel === undefined ? (
                      <span className="text-slate-400">—</span>
                    ) : (
                      <span className="font-semibold">{String(sel.nilai_rapor).replace(".", ",")}</span>
                    )}
                    {sel && sel.status !== "lengkap" && sel.nilai_rapor !== null && (
                      <span className="ml-1 text-xs text-amber-600">({sel.status})</span>
                    )}
                  </td>
                );
              })}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

interface RaporData {
  siswa: { id: number; nis: string | null; nisn: string; nama: string };
  kelas: { nama: string; jurusan: string; wali_kelas: string | null };
  nilai: { mapel: string; kode_mapel: string; nilai_rapor: number | null; predikat: string | null; capaian: string | null; status: string }[];
  kehadiran: { sakit: number; izin: number; alpa: number };
  catatan_wali_kelas: string | null;
  status_cetak: { terkunci: boolean; mapel_belum_terkirim: { mapel: string; guru: string; label_status: string }[] };
}

interface BarisKehadiran {
  siswa_id: number;
  nama: string;
  sakit: number;
  izin: number;
  alpa: number;
}

function TabSiswa({ kelasId }: { kelasId: number }) {
  const { data, error, loading, reload } = useLoad<BarisKehadiran[]>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/kehadiran`),
    [kelasId]
  );
  const [dipilih, setDipilih] = useState<BarisKehadiran | null>(null);

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        <p className="text-sm text-slate-600">
          Klik siswa untuk mengisi catatan & kehadiran, melihat pratinjau rapor, dan mengunduh PDF.
        </p>
        <button
          className={`${btnBiru} ml-auto`}
          onClick={() => void api.download(`/wali-kelas/kelas/${kelasId}/rapor.pdf`, "rapor-semua.pdf")}
        >
          Unduh Rapor Satu Kelas (PDF)
        </button>
      </div>
      <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">Siswa</th>
              <th className="px-4 py-3 font-medium">Sakit</th>
              <th className="px-4 py-3 font-medium">Izin</th>
              <th className="px-4 py-3 font-medium">Alpa</th>
              <th className="px-4 py-3 font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {data.map((s) => (
              <tr key={s.siswa_id} className="border-b border-slate-100 last:border-0">
                <td className="px-4 py-2.5 font-medium">{s.nama}</td>
                <td className="px-4 py-2.5">{s.sakit}</td>
                <td className="px-4 py-2.5">{s.izin}</td>
                <td className="px-4 py-2.5">{s.alpa}</td>
                <td className="px-4 py-2.5">
                  <button onClick={() => setDipilih(s)} className={btnKecil}>
                    Catatan, Kehadiran & Rapor
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {dipilih && (
        <ModalSiswa
          kelasId={kelasId}
          siswa={dipilih}
          onTutup={() => {
            setDipilih(null);
            void reload();
          }}
        />
      )}
    </div>
  );
}

function ModalSiswa({
  kelasId,
  siswa,
  onTutup,
}: {
  kelasId: number;
  siswa: BarisKehadiran;
  onTutup: () => void;
}) {
  const aksi = useAksi();
  const [catatanHtml, setCatatanHtml] = useState<string | null>(null);
  const [sakit, setSakit] = useState(String(siswa.sakit));
  const [izin, setIzin] = useState(String(siswa.izin));
  const [alpa, setAlpa] = useState(String(siswa.alpa));

  const { data: catatan } = useLoad<{ catatan_html: string | null }>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/catatan`),
    [kelasId, siswa.siswa_id]
  );
  const { data: rapor } = useLoad<RaporData>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/rapor`),
    [kelasId, siswa.siswa_id]
  );

  async function simpanCatatanKehadiran() {
    const hasil = await aksi.jalankan(async () => {
      if (catatanHtml !== null) {
        await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/catatan`, {
          catatan_html: catatanHtml,
        });
      }
      await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/kehadiran`, {
        sakit: Number(sakit || 0),
        izin: Number(izin || 0),
        alpa: Number(alpa || 0),
      });
    }, "Catatan dan kehadiran disimpan.");
    return hasil;
  }

  const terkunci = rapor?.status_cetak.terkunci ?? true;

  return (
    <Modal judul={siswa.nama} onTutup={onTutup} lebar="max-w-3xl">
      <div className="space-y-4">
        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Catatan Wali Kelas</p>
          <div className="overflow-hidden rounded-lg border border-slate-300">
            {catatan ? (
              <QuillEditor
                nilaiAwal={catatan.catatan_html ?? ""}
                onChange={setCatatanHtml}
                placeholder="Tulis catatan untuk siswa ini…"
              />
            ) : (
              <p className="p-3 text-sm text-slate-500">Memuat editor…</p>
            )}
          </div>
        </div>

        <div className="grid grid-cols-3 gap-3">
          {(
            [
              ["Sakit (hari)", sakit, setSakit],
              ["Izin (hari)", izin, setIzin],
              ["Alpa (hari)", alpa, setAlpa],
            ] as const
          ).map(([label, nilai, set]) => (
            <label key={label} className="block text-sm font-medium text-slate-700">
              {label}
              <input
                type="number"
                min={0}
                value={nilai}
                onChange={(e) => set(e.target.value)}
                className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-emerald-600"
              />
            </label>
          ))}
        </div>

        <PesanBox pesan={aksi.pesan} />
        <button onClick={() => void simpanCatatanKehadiran()} disabled={aksi.sibuk} className={btnPrimer}>
          {aksi.sibuk ? "Menyimpan…" : "Simpan Catatan & Kehadiran"}
        </button>

        <div className="border-t border-slate-200 pt-4">
          <div className="flex flex-wrap items-center gap-2">
            <h4 className="font-semibold">Pratinjau Rapor</h4>
            <Chip
              teks={terkunci ? "Terkunci — belum semua mapel terkirim" : "Siap cetak"}
              warna={terkunci ? "merah" : "hijau"}
            />
            <button
              disabled={terkunci}
              onClick={() =>
                void api.download(
                  `/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/rapor.pdf`,
                  `rapor-${siswa.nama.replace(/\s+/g, "-")}.pdf`
                )
              }
              className={`${btnBiru} ml-auto`}
            >
              Unduh PDF
            </button>
          </div>
          {terkunci && rapor && (
            <p className="mt-2 text-sm text-red-700">
              Belum terkirim: {rapor.status_cetak.mapel_belum_terkirim.map((m) => `${m.mapel} (${m.guru})`).join(", ")}
            </p>
          )}
          {rapor && (
            <div className="mt-3 overflow-hidden rounded-xl border border-slate-200">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-slate-50 text-left text-slate-500">
                    <th className="px-3 py-2 font-medium">Mapel</th>
                    <th className="px-3 py-2 font-medium">Nilai</th>
                    <th className="px-3 py-2 font-medium">Predikat</th>
                    <th className="px-3 py-2 font-medium">Capaian</th>
                  </tr>
                </thead>
                <tbody>
                  {rapor.nilai.map((n) => (
                    <tr key={n.kode_mapel} className="border-t border-slate-100 align-top">
                      <td className="px-3 py-2 font-medium">{n.mapel}</td>
                      <td className="px-3 py-2">{n.nilai_rapor === null ? "—" : String(n.nilai_rapor).replace(".", ",")}</td>
                      <td className="px-3 py-2">{n.predikat ?? "—"}</td>
                      <td className="px-3 py-2 text-slate-600">{n.capaian ?? "—"}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        <div className="flex justify-end">
          <button onClick={onTutup} className={btnNetral}>
            Tutup
          </button>
        </div>
      </div>
    </Modal>
  );
}
