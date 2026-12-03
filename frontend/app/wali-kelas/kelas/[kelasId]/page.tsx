"use client";

import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { api, getSession } from "@/lib/api";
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
              tab === t ? "bg-indigo-600 text-white" : "text-slate-600 hover:bg-slate-100"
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
        <button
          className={`${btnBiru} ml-auto`}
          disabled={data.ringkasan.rapor_cetak_terkunci || aksi.sibuk}
          title={data.ringkasan.rapor_cetak_terkunci ? "Leger terkunci sampai semua mapel terkirim" : undefined}
          onClick={() =>
            void aksi.jalankan(
              () => api.download(`/wali-kelas/kelas/${kelasId}/leger.pdf`, "leger.pdf"),
              "Leger diunduh."
            )
          }
        >
          Unduh Leger (PDF)
        </button>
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
  kelas: { nama: string; jurusan: string; wali_kelas: string | null; fase?: string };
  nilai: { mapel: string; kode_mapel: string; kelompok: string | null; nilai_rapor: number | null; predikat: string | null; capaian: string | null; status: string }[];
  kehadiran: { sakit: number; izin: number; alpa: number };
  catatan_wali_kelas: string | null;
  kokurikuler: string | null;
  ekstrakurikuler: { kegiatan: string; keterangan: string | null }[];
  pkl: { nama_dudi: string; lokasi: string | null; tanggal_mulai: string | null; tanggal_selesai: string | null; nilai: number | null; keterangan: string | null } | null;
  prestasi: { jenis_prestasi: string; keterangan: string | null }[];
  keputusan: { keputusan: string; keterangan: string | null; label: string } | null;
  semester: string;
  status_cetak: { terkunci: boolean; mapel_belum_terkirim: { mapel: string; guru: string; label_status: string }[] };
}

interface BarisEkskul {
  kegiatan: string;
  keterangan: string;
}

interface BarisPrestasi {
  jenis_prestasi: string;
  keterangan: string;
}

interface IsiPkl {
  nama_dudi: string;
  lokasi: string;
  tanggal_mulai: string;
  tanggal_selesai: string;
  nilai: string;
  keterangan: string;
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
  const aksi = useAksi();

  async function unduh(path: string, namaFile: string) {
    await aksi.jalankan(() => api.download(path, namaFile));
  }

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-3">
      <PesanBox pesan={aksi.pesan} />
      <div className="flex flex-wrap items-center gap-2">
        <p className="text-sm text-slate-600">
          Klik siswa untuk mengisi catatan & kehadiran, melihat pratinjau rapor, dan mengunduh PDF.
        </p>
        <button
          className={`${btnNetral} ml-auto`}
          onClick={() => void unduh(`/wali-kelas/kelas/${kelasId}/sampul.pdf`, "sampul-semua.pdf")}
        >
          Unduh Sampul Satu Kelas (PDF)
        </button>
        <button
          className={btnBiru}
          onClick={() => void unduh(`/wali-kelas/kelas/${kelasId}/rapor.pdf`, "rapor-semua.pdf")}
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
                  <div className="flex flex-wrap gap-1.5">
                    <button onClick={() => setDipilih(s)} className={btnKecil}>
                      Catatan, Kehadiran & Rapor
                    </button>
                    <button
                      onClick={() => void unduh(`/wali-kelas/kelas/${kelasId}/siswa/${s.siswa_id}/rapor.pdf`, `rapor-${s.nama.replace(/\s+/g, "-")}.pdf`)}
                      className={btnKecil}
                    >
                      Rapor
                    </button>
                    <button
                      onClick={() => void unduh(`/wali-kelas/kelas/${kelasId}/siswa/${s.siswa_id}/identitas.pdf`, `identitas-${s.nama.replace(/\s+/g, "-")}.pdf`)}
                      className={btnKecil}
                    >
                      Identitas
                    </button>
                    <button
                      onClick={() => void unduh(`/wali-kelas/kelas/${kelasId}/siswa/${s.siswa_id}/sampul.pdf`, `sampul-${s.nama.replace(/\s+/g, "-")}.pdf`)}
                      className={btnKecil}
                    >
                      Sampul
                    </button>
                  </div>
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
  const [kokurikulerHtml, setKokurikulerHtml] = useState<string | null>(null);
  const [sakit, setSakit] = useState(String(siswa.sakit));
  const [izin, setIzin] = useState(String(siswa.izin));
  const [alpa, setAlpa] = useState(String(siswa.alpa));
  const [ekskul, setEkskul] = useState<BarisEkskul[] | null>(null);
  const [prestasi, setPrestasi] = useState<BarisPrestasi[] | null>(null);
  const [pkl, setPkl] = useState<IsiPkl | null>(null);
  const [pklTersimpan, setPklTersimpan] = useState(false);
  const semesterGenap = getSession()?.konteks.semester === "genap";
  const [keputusan, setKeputusan] = useState("");
  const [keputusanKet, setKeputusanKet] = useState("");
  const [keputusanDimuat, setKeputusanDimuat] = useState(false);

  const { data: catatan } = useLoad<{ catatan_html: string | null }>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/catatan`),
    [kelasId, siswa.siswa_id]
  );
  const { data: kokurikuler } = useLoad<{ kokurikuler_html: string | null }>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/kokurikuler`),
    [kelasId, siswa.siswa_id]
  );
  const { data: ekskulData } = useLoad<{ kegiatan: string; keterangan: string | null }[]>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/ekstrakurikuler`),
    [kelasId, siswa.siswa_id]
  );
  const { data: pklData } = useLoad<{ pkl: { nama_dudi: string; lokasi: string | null; tanggal_mulai: string | null; tanggal_selesai: string | null; nilai: number | null; keterangan: string | null } | null }>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/pkl`),
    [kelasId, siswa.siswa_id]
  );
  const { data: prestasiData } = useLoad<{ jenis_prestasi: string; keterangan: string | null }[]>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/prestasi`),
    [kelasId, siswa.siswa_id]
  );
  const { data: keputusanData } = useLoad<{ keputusan: { keputusan: string; keterangan: string | null } | null }>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/keputusan`),
    [kelasId, siswa.siswa_id]
  );
  const { data: rapor, reload: muatRapor } = useLoad<RaporData>(
    () => api.get(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/rapor`),
    [kelasId, siswa.siswa_id]
  );

  useEffect(() => {
    if (ekskulData && ekskul === null) {
      setEkskul(ekskulData.map((e) => ({ kegiatan: e.kegiatan, keterangan: e.keterangan ?? "" })));
    }
  }, [ekskulData, ekskul]);

  useEffect(() => {
    if (prestasiData && prestasi === null) {
      setPrestasi(prestasiData.map((p) => ({ jenis_prestasi: p.jenis_prestasi, keterangan: p.keterangan ?? "" })));
    }
  }, [prestasiData, prestasi]);

  useEffect(() => {
    if (keputusanData && !keputusanDimuat) {
      setKeputusan(keputusanData.keputusan?.keputusan ?? "");
      setKeputusanKet(keputusanData.keputusan?.keterangan ?? "");
      setKeputusanDimuat(true);
    }
  }, [keputusanData, keputusanDimuat]);

  useEffect(() => {
    if (pklData && pkl === null) {
      const p = pklData.pkl;
      setPklTersimpan(!!p);
      setPkl({
        nama_dudi: p?.nama_dudi ?? "",
        lokasi: p?.lokasi ?? "",
        tanggal_mulai: p?.tanggal_mulai ?? "",
        tanggal_selesai: p?.tanggal_selesai ?? "",
        nilai: p?.nilai === null || p?.nilai === undefined ? "" : String(p.nilai),
        keterangan: p?.keterangan ?? "",
      });
    }
  }, [pklData, pkl]);

  async function simpanCatatanKehadiran() {
    const hasil = await aksi.jalankan(async () => {
      if (catatanHtml !== null) {
        await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/catatan`, {
          catatan_html: catatanHtml,
        });
      }
      if (kokurikulerHtml !== null) {
        await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/kokurikuler`, {
          kokurikuler_html: kokurikulerHtml,
        });
      }
      await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/kehadiran`, {
        sakit: Number(sakit || 0),
        izin: Number(izin || 0),
        alpa: Number(alpa || 0),
      });
      await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/ekstrakurikuler`, {
        items: (ekskul ?? [])
          .filter((e) => e.kegiatan.trim() !== "")
          .map((e) => ({ kegiatan: e.kegiatan.trim(), keterangan: e.keterangan.trim() || null })),
      });
      await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/prestasi`, {
        items: (prestasi ?? [])
          .filter((p) => p.jenis_prestasi.trim() !== "")
          .map((p) => ({ jenis_prestasi: p.jenis_prestasi.trim(), keterangan: p.keterangan.trim() || null })),
      });
      if (semesterGenap && keputusan !== "") {
        await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/keputusan`, {
          keputusan,
          keterangan: keputusanKet.trim() || null,
        });
      }
      if (pkl && pkl.nama_dudi.trim() !== "") {
        await api.put(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/pkl`, {
          nama_dudi: pkl.nama_dudi.trim(),
          lokasi: pkl.lokasi.trim() || null,
          tanggal_mulai: pkl.tanggal_mulai || null,
          tanggal_selesai: pkl.tanggal_selesai || null,
          nilai: pkl.nilai === "" ? null : Number(pkl.nilai),
          keterangan: pkl.keterangan.trim() || null,
        });
        setPklTersimpan(true);
      }
    }, "Catatan, kehadiran, dan pelengkap rapor disimpan.");
    if (hasil !== null) void muatRapor();
    return hasil;
  }

  async function hapusPkl() {
    const hasil = await aksi.jalankan(async () => {
      await api.del(`/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/pkl`);
      setPkl({ nama_dudi: "", lokasi: "", tanggal_mulai: "", tanggal_selesai: "", nilai: "", keterangan: "" });
      setPklTersimpan(false);
    }, "Data PKL dihapus.");
    if (hasil !== null) void muatRapor();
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
                className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
              />
            </label>
          ))}
        </div>

        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Deskripsi Capaian Kokurikuler (P5 / Profil Lulusan)</p>
          <div className="overflow-hidden rounded-lg border border-slate-300">
            {kokurikuler ? (
              <QuillEditor
                nilaiAwal={kokurikuler.kokurikuler_html ?? ""}
                onChange={setKokurikulerHtml}
                placeholder="Dimensi Profil Lulusan yang sudah diperkuat dan yang masih perlu penguatan…"
              />
            ) : (
              <p className="p-3 text-sm text-slate-500">Memuat editor…</p>
            )}
          </div>
        </div>

        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Ekstrakurikuler</p>
          <div className="space-y-2">
            {(ekskul ?? []).map((baris, i) => (
              <div key={i} className="flex gap-2">
                <input
                  value={baris.kegiatan}
                  onChange={(e) =>
                    setEkskul((lama) => (lama ?? []).map((b, j) => (j === i ? { ...b, kegiatan: e.target.value } : b)))
                  }
                  placeholder="Kegiatan, mis. Pramuka"
                  className="w-2/5 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
                <input
                  value={baris.keterangan}
                  onChange={(e) =>
                    setEkskul((lama) => (lama ?? []).map((b, j) => (j === i ? { ...b, keterangan: e.target.value } : b)))
                  }
                  placeholder="Keterangan capaian"
                  className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
                <button
                  onClick={() => setEkskul((lama) => (lama ?? []).filter((_, j) => j !== i))}
                  className={btnKecil}
                >
                  Hapus
                </button>
              </div>
            ))}
            <button
              onClick={() => setEkskul((lama) => [...(lama ?? []), { kegiatan: "", keterangan: "" }])}
              className={btnKecil}
            >
              + Tambah Ekstrakurikuler
            </button>
          </div>
          <p className="mt-1 text-xs text-slate-500">
            Baris di atas hanya isian Anda; keterangan dari guru pembina ekskul tampil di rapor tetapi diisi dari panel pembina.
          </p>
        </div>

        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Prestasi Siswa</p>
          <div className="space-y-2">
            {(prestasi ?? []).map((baris, i) => (
              <div key={i} className="flex gap-2">
                <input
                  value={baris.jenis_prestasi}
                  onChange={(e) =>
                    setPrestasi((lama) => (lama ?? []).map((b, j) => (j === i ? { ...b, jenis_prestasi: e.target.value } : b)))
                  }
                  placeholder="Jenis prestasi, mis. Juara 1 LKS Tingkat Kabupaten"
                  className="w-2/5 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
                <input
                  value={baris.keterangan}
                  onChange={(e) =>
                    setPrestasi((lama) => (lama ?? []).map((b, j) => (j === i ? { ...b, keterangan: e.target.value } : b)))
                  }
                  placeholder="Keterangan"
                  className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
                <button
                  onClick={() => setPrestasi((lama) => (lama ?? []).filter((_, j) => j !== i))}
                  className={btnKecil}
                >
                  Hapus
                </button>
              </div>
            ))}
            <button
              onClick={() => setPrestasi((lama) => [...(lama ?? []), { jenis_prestasi: "", keterangan: "" }])}
              className={btnKecil}
            >
              + Tambah Prestasi
            </button>
          </div>
        </div>

        <div>
          <div className="mb-1 flex items-center gap-2">
            <p className="text-sm font-medium text-slate-700">Praktik Kerja Lapangan (PKL)</p>
            {pklTersimpan && (
              <button onClick={() => void hapusPkl()} disabled={aksi.sibuk} className={btnKecil}>
                Hapus Data PKL
              </button>
            )}
          </div>
          <p className="mb-2 text-xs text-slate-500">
            Isi hanya bila siswa menjalani PKL pada semester ini. Kosongkan nama DU/DI bila tidak ada.
          </p>
          {pkl && (
            <div className="grid grid-cols-2 gap-3">
              <label className="block text-sm font-medium text-slate-700">
                Nama DU/DI
                <input
                  value={pkl.nama_dudi}
                  onChange={(e) => setPkl({ ...pkl, nama_dudi: e.target.value })}
                  placeholder="Mis. PT Telkom Akses"
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Lokasi
                <input
                  value={pkl.lokasi}
                  onChange={(e) => setPkl({ ...pkl, lokasi: e.target.value })}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Tanggal Mulai
                <input
                  type="date"
                  value={pkl.tanggal_mulai}
                  onChange={(e) => setPkl({ ...pkl, tanggal_mulai: e.target.value })}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Tanggal Selesai
                <input
                  type="date"
                  value={pkl.tanggal_selesai}
                  onChange={(e) => setPkl({ ...pkl, tanggal_selesai: e.target.value })}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Nilai PKL
                <input
                  type="number"
                  min={0}
                  max={100}
                  step="0.01"
                  value={pkl.nilai}
                  onChange={(e) => setPkl({ ...pkl, nilai: e.target.value })}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
              <label className="col-span-2 block text-sm font-medium text-slate-700">
                Keterangan dari Dunia Kerja
                <textarea
                  value={pkl.keterangan}
                  onChange={(e) => setPkl({ ...pkl, keterangan: e.target.value })}
                  rows={2}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
            </div>
          )}
        </div>

        {semesterGenap && (
          <div>
            <p className="mb-1 text-sm font-medium text-slate-700">Keputusan Akhir Tahun (Semester Genap)</p>
            <p className="mb-2 text-xs text-slate-500">
              Hasil rapat dewan guru: siswa dinyatakan naik kelas atau lulus (khusus kelas XII). Tampil di rapor semester genap.
            </p>
            <div className="grid grid-cols-2 gap-3">
              <label className="block text-sm font-medium text-slate-700">
                Keputusan
                <select
                  value={keputusan}
                  onChange={(e) => setKeputusan(e.target.value)}
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                >
                  <option value="">— Belum diputuskan —</option>
                  <option value="naik">Naik Kelas</option>
                  <option value="tidak_naik">Tidak Naik Kelas</option>
                  <option value="lulus">Lulus (Kelas XII)</option>
                  <option value="tidak_lulus">Tidak Lulus (Kelas XII)</option>
                </select>
              </label>
              <label className="block text-sm font-medium text-slate-700">
                Keterangan
                <input
                  value={keputusanKet}
                  onChange={(e) => setKeputusanKet(e.target.value)}
                  placeholder="Mis. Memenuhi syarat kenaikan kelas"
                  className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
                />
              </label>
            </div>
          </div>
        )}

        <PesanBox pesan={aksi.pesan} />
        <button onClick={() => void simpanCatatanKehadiran()} disabled={aksi.sibuk} className={btnPrimer}>
          {aksi.sibuk ? "Menyimpan…" : "Simpan Catatan, Kehadiran & Pelengkap"}
        </button>

        <div className="border-t border-slate-200 pt-4">
          <div className="flex flex-wrap items-center gap-2">
            <h4 className="font-semibold">Pratinjau Rapor</h4>
            <Chip
              teks={terkunci ? "Terkunci — belum semua mapel terkirim" : "Siap cetak"}
              warna={terkunci ? "merah" : "hijau"}
            />
            <button
              onClick={() =>
                void api.download(
                  `/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/identitas.pdf`,
                  `identitas-${siswa.nama.replace(/\s+/g, "-")}.pdf`
                )
              }
              className={`${btnNetral} ml-auto`}
            >
              Halaman Identitas (PDF)
            </button>
            <button
              onClick={() =>
                void api.download(
                  `/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/sampul.pdf`,
                  `sampul-${siswa.nama.replace(/\s+/g, "-")}.pdf`
                )
              }
              className={btnNetral}
            >
              Sampul (PDF)
            </button>
            <button
              disabled={terkunci}
              onClick={() =>
                void api.download(
                  `/wali-kelas/kelas/${kelasId}/siswa/${siswa.siswa_id}/rapor.pdf`,
                  `rapor-${siswa.nama.replace(/\s+/g, "-")}.pdf`
                )
              }
              className={btnBiru}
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
                  {rapor.nilai.flatMap((n, i) => {
                    const tampilGrup = i === 0 || rapor.nilai[i - 1].kelompok !== n.kelompok;
                    const barisNilai = (
                      <tr key={n.kode_mapel} className="border-t border-slate-100 align-top">
                        <td className="px-3 py-2 font-medium">{n.mapel}</td>
                        <td className="px-3 py-2">{n.nilai_rapor === null ? "—" : String(n.nilai_rapor).replace(".", ",")}</td>
                        <td className="px-3 py-2">{n.predikat ?? "—"}</td>
                        <td className="px-3 py-2 text-slate-600">{n.capaian ?? "—"}</td>
                      </tr>
                    );
                    if (!tampilGrup) return [barisNilai];
                    return [
                      <tr key={`grup-${n.kelompok ?? "lainnya"}-${i}`} className="border-t border-slate-200 bg-slate-100">
                        <td colSpan={4} className="px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-600">
                          Kelompok {n.kelompok ?? "Lainnya"}
                        </td>
                      </tr>,
                      barisNilai,
                    ];
                  })}
                </tbody>
              </table>
              <div className="space-y-1 border-t border-slate-100 px-3 py-2 text-sm text-slate-600">
                <p>
                  <span className="font-medium text-slate-700">Ekstrakurikuler:</span>{" "}
                  {rapor.ekstrakurikuler.length
                    ? rapor.ekstrakurikuler.map((e) => e.kegiatan).join(", ")
                    : "tidak ada"}
                </p>
                <p>
                  <span className="font-medium text-slate-700">Kokurikuler:</span> {rapor.kokurikuler ?? "—"}
                </p>
                <p>
                  <span className="font-medium text-slate-700">PKL:</span>{" "}
                  {rapor.pkl ? `${rapor.pkl.nama_dudi}${rapor.pkl.nilai !== null ? ` (nilai ${String(rapor.pkl.nilai).replace(".", ",")})` : ""}` : "tidak ada"}
                </p>
                <p>
                  <span className="font-medium text-slate-700">Prestasi:</span>{" "}
                  {rapor.prestasi.length
                    ? rapor.prestasi.map((p) => p.jenis_prestasi).join("; ")
                    : "tidak ada"}
                </p>
                {rapor.semester === "genap" && (
                  <p>
                    <span className="font-medium text-slate-700">Keputusan:</span>{" "}
                    {rapor.keputusan ? rapor.keputusan.label : "belum diputuskan"}
                  </p>
                )}
              </div>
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
