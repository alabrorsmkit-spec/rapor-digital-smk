"use client";

import { useParams } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { api, ApiError } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import {
  btnBahaya, btnBiru, btnKecil, btnNetral, btnPrimer, Chip, ErrorBox, Field, inputCls,
  Loading, Modal, PesanBox, warnaStatusKirim,
} from "@/components/ui";
import QuillEditor from "@/components/QuillEditor";

interface Beranda {
  guru_mapel_kelas_id: number;
  mapel: { id: number; kode: string; nama: string };
  kelas: { id: number; nama: string; kurikulum: string; wali_kelas: string | null };
  tahun_ajaran: string;
  semester: string;
  jam_per_minggu: number;
  status_kirim: string;
  jumlah_siswa: number;
  siswa: { siswa_id: number; nis: string | null; nisn: string; nama: string; jenis_kelamin: string }[];
}

interface Tp {
  id: number;
  urutan: number;
  ringkasan_html: string;
  ringkasan_plain: string;
  batas_ketercapaian: number;
}

interface BarisNilai {
  siswa_id: number;
  nisn: string;
  nama: string;
  nilai: number | null;
}

const TAB = ["Beranda", "Bobot", "TP / Lingkup Materi", "Sumatif", "SAS", "Penilaian & Kirim", "Perkembangan"] as const;

export default function PengampuPage() {
  const params = useParams<{ gmkId: string }>();
  const gmkId = Number(params.gmkId);
  const [tab, setTab] = useState<(typeof TAB)[number]>("Beranda");

  const { data: beranda, error, loading, reload } = useLoad<Beranda>(
    () => api.get(`/guru/guru-mapel-kelas/${gmkId}`),
    [gmkId]
  );

  if (loading) return <Loading />;
  if (error || !beranda) return <ErrorBox pesan={error ?? "Pengampu tidak ditemukan"} cobaLagi={() => void reload()} />;

  const terkirim = beranda.status_kirim === "terkirim";

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <h2 className="text-lg font-semibold">
          {beranda.mapel.nama} — {beranda.kelas.nama}
        </h2>
        <Chip
          teks={terkirim ? "Sudah Upload (terkunci)" : "Draft"}
          warna={terkirim ? "hijau" : "kuning"}
        />
      </div>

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

      {tab === "Beranda" && <TabBeranda beranda={beranda} />}
      {tab === "Bobot" && <TabBobot gmkId={gmkId} terkirim={terkirim} />}
      {tab === "TP / Lingkup Materi" && <TabTp gmkId={gmkId} terkirim={terkirim} />}
      {tab === "Sumatif" && <TabNilai gmkId={gmkId} terkirim={terkirim} jenis="sumatif" />}
      {tab === "SAS" && <TabNilai gmkId={gmkId} terkirim={terkirim} jenis="sas" />}
      {tab === "Penilaian & Kirim" && (
        <TabPenilaian gmkId={gmkId} terkirim={terkirim} onTerkirim={() => void reload()} />
      )}
      {tab === "Perkembangan" && <TabPerkembangan gmkId={gmkId} />}
    </div>
  );
}

interface PerkembanganResp {
  mapel: { id: number; kode: string; nama: string };
  kelas: string;
  daftar: {
    siswa_id: number;
    nama: string;
    riwayat: { tahun_ajaran: string; semester: string; kelas: string; nilai_rapor: number | null }[];
  }[];
}

function TabPerkembangan({ gmkId }: { gmkId: number }) {
  const { data, error, loading, reload } = useLoad<PerkembanganResp>(
    () => api.get(`/guru/guru-mapel-kelas/${gmkId}/perkembangan`),
    [gmkId]
  );

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-3">
      <p className="text-sm text-slate-600">
        Riwayat nilai akhir {data.mapel.nama} tiap siswa kelas ini pada semester-semester sebelumnya
        (tahun ajaran dan kelas saat nilai itu diperoleh).
      </p>
      <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">Siswa</th>
              <th className="px-4 py-3 font-medium">Riwayat Nilai Rapor</th>
            </tr>
          </thead>
          <tbody>
            {data.daftar.map((s) => (
              <tr key={s.siswa_id} className="border-b border-slate-100 align-top last:border-0">
                <td className="whitespace-nowrap px-4 py-2.5 font-medium">{s.nama}</td>
                <td className="px-4 py-2.5">
                  {s.riwayat.length === 0 ? (
                    <span className="text-slate-400">Belum ada riwayat</span>
                  ) : (
                    <div className="flex flex-wrap gap-1.5">
                      {s.riwayat.map((r, i) => (
                        <span key={i} className="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">
                          {r.tahun_ajaran} {r.semester === "ganjil" ? "Ganjil" : "Genap"} · {r.kelas}:{" "}
                          <strong>{r.nilai_rapor === null ? "—" : String(r.nilai_rapor).replace(".", ",")}</strong>
                        </span>
                      ))}
                    </div>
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

function TabBeranda({ beranda }: { beranda: Beranda }) {
  return (
    <div className="space-y-4">
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[
          { label: "Mata Pelajaran", nilai: beranda.mapel.nama },
          { label: "Kelas", nilai: beranda.kelas.nama },
          { label: "Wali Kelas", nilai: beranda.kelas.wali_kelas ?? "—" },
          { label: "Jumlah Siswa", nilai: String(beranda.jumlah_siswa) },
        ].map((k) => (
          <div key={k.label} className="rounded-2xl bg-white p-5 shadow-sm">
            <p className="text-sm text-slate-500">{k.label}</p>
            <p className="mt-1 text-lg font-semibold">{k.nilai}</p>
          </div>
        ))}
      </div>
      <div className="rounded-2xl bg-white p-5 shadow-sm">
        <h3 className="font-semibold">Daftar Siswa</h3>
        <ol className="mt-2 list-inside list-decimal space-y-0.5 text-sm text-slate-700">
          {beranda.siswa.map((s) => (
            <li key={s.siswa_id}>
              {s.nama} <span className="text-slate-400">(NISN {s.nisn})</span>
            </li>
          ))}
        </ol>
      </div>
    </div>
  );
}

interface Bobot {
  jam_per_minggu: number;
  bobot_sumatif: number;
  bobot_sas: number;
  persentase: { sumatif: number; sas: number };
  status_kirim: string;
}

function TabBobot({ gmkId, terkirim }: { gmkId: number; terkirim: boolean }) {
  const { data, error, loading, reload } = useLoad<Bobot>(() => api.get(`/guru/guru-mapel-kelas/${gmkId}/bobot`), [gmkId]);
  const [jam, setJam] = useState("");
  const [sumatif, setSumatif] = useState("");
  const [sas, setSas] = useState("");
  const aksi = useAksi();

  useEffect(() => {
    if (data) {
      setJam(String(data.jam_per_minggu));
      setSumatif(String(data.bobot_sumatif));
      setSas(String(data.bobot_sas));
    }
  }, [data]);

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  const totalIsian = (Number(sumatif) || 0) + (Number(sas) || 0);

  async function simpan() {
    const hasil = await aksi.jalankan(
      () =>
        api.put(`/guru/guru-mapel-kelas/${gmkId}/bobot`, {
          jam_per_minggu: Number(jam),
          bobot_sumatif: Number(sumatif),
          bobot_sas: Number(sas),
        }),
      "Bobot disimpan. Nilai rapor semua siswa dihitung ulang."
    );
    if (hasil !== null) void reload();
  }

  return (
    <div className="space-y-4">
    <div className="max-w-xl space-y-3 rounded-2xl bg-white p-5 shadow-sm">
      <p className="text-sm text-slate-600">
        Bobot disimpan mentah (mis. 1 dan 1 untuk 50:50, atau 2 dan 1). Persentase hanya tampilan turunan.
        Dari isian saat ini: Sumatif {totalIsian > 0 ? Math.round(((Number(sumatif) || 0) / totalIsian) * 1000) / 10 : 0}% — SAS {totalIsian > 0 ? Math.round(((Number(sas) || 0) / totalIsian) * 1000) / 10 : 0}% (tersimpan: Sumatif {data.persentase.sumatif}% — SAS {data.persentase.sas}%).
      </p>
      <div className="grid grid-cols-3 gap-3">
        <Field label="Jam / Minggu">
          <input type="number" min={1} value={jam} onChange={(e) => setJam(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
        <Field label="Bobot Sumatif">
          <input type="number" min={0} value={sumatif} onChange={(e) => setSumatif(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
        <Field label="Bobot SAS">
          <input type="number" min={0} value={sas} onChange={(e) => setSas(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
      </div>
      <PesanBox pesan={aksi.pesan} />
      {!terkirim && (
        <button onClick={() => void simpan()} disabled={aksi.sibuk} className={btnPrimer}>
          {aksi.sibuk ? "Menyimpan…" : "Simpan Bobot"}
        </button>
      )}
      {terkirim && <p className="text-sm text-amber-700">Nilai sudah dikirim — bobot terkunci. Hubungi admin untuk membuka.</p>}
    </div>
    <KartuPredikat gmkId={gmkId} terkirim={terkirim} />
    </div>
  );
}

interface PredikatAmbang {
  predikat_sangat_baik: number;
  predikat_baik: number;
  predikat_cukup: number;
  status_kirim: string;
}

function KartuPredikat({ gmkId, terkirim }: { gmkId: number; terkirim: boolean }) {
  const { data, error, loading, reload } = useLoad<PredikatAmbang>(() => api.get(`/guru/guru-mapel-kelas/${gmkId}/predikat`), [gmkId]);
  const [sb, setSb] = useState("");
  const [bk, setBk] = useState("");
  const [ck, setCk] = useState("");
  const aksi = useAksi();

  useEffect(() => {
    if (data) {
      setSb(String(data.predikat_sangat_baik));
      setBk(String(data.predikat_baik));
      setCk(String(data.predikat_cukup));
    }
  }, [data]);

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  async function simpan() {
    const hasil = await aksi.jalankan(
      () =>
        api.put(`/guru/guru-mapel-kelas/${gmkId}/predikat`, {
          predikat_sangat_baik: Number(sb),
          predikat_baik: Number(bk),
          predikat_cukup: Number(ck),
        }),
      "Ambang predikat disimpan."
    );
    if (hasil !== null) void reload();
  }

  return (
    <div className="max-w-xl space-y-3 rounded-2xl bg-white p-5 shadow-sm">
      <h3 className="font-semibold text-slate-800">Predikat Nilai Rapor</h3>
      <p className="text-sm text-slate-600">
        Ambang predikat untuk mapel dan kelas ini — diatur oleh guru, berlaku pada rapor siswa. Nilai di atau di
        atas batas menjadi predikatnya; urutan wajib menurun dan di bawah Cukup menjadi “Perlu Bimbingan”. Batas
        ketercapaian tiap TP diatur saat membuat TP pada tab TP / Lingkup Materi.
      </p>
      <div className="grid grid-cols-3 gap-3">
        <Field label="Sangat Baik ≥">
          <input type="number" min={0} max={100} step="0.01" value={sb} onChange={(e) => setSb(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
        <Field label="Baik ≥">
          <input type="number" min={0} max={100} step="0.01" value={bk} onChange={(e) => setBk(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
        <Field label="Cukup ≥">
          <input type="number" min={0} max={100} step="0.01" value={ck} onChange={(e) => setCk(e.target.value)} disabled={terkirim} className={inputCls} />
        </Field>
      </div>
      <PesanBox pesan={aksi.pesan} />
      {!terkirim && (
        <button onClick={() => void simpan()} disabled={aksi.sibuk} className={btnPrimer}>
          {aksi.sibuk ? "Menyimpan…" : "Simpan Predikat"}
        </button>
      )}
      {terkirim && <p className="text-sm text-amber-700">Nilai sudah dikirim — predikat terkunci. Hubungi admin untuk membuka.</p>}
    </div>
  );
}

function TabTp({ gmkId, terkirim }: { gmkId: number; terkirim: boolean }) {
  const { data, error, loading, reload } = useLoad<Tp[]>(() => api.get(`/guru/guru-mapel-kelas/${gmkId}/tp`), [gmkId]);
  const [form, setForm] = useState<Tp | "baru" | null>(null);
  const aksi = useAksi();

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  async function hapus(tp: Tp) {
    if (!window.confirm(`Hapus TP Ke-${tp.urutan}? Nilai Sumatif pada TP ini ikut terhapus.`)) return;
    const hasil = await aksi.jalankan(() => api.del(`/guru/guru-mapel-kelas/${gmkId}/tp/${tp.id}`), "TP dihapus.");
    if (hasil !== null) void reload();
  }

  return (
    <div className="space-y-3">
      <div className="flex items-center gap-2">
        <p className="text-sm text-slate-600">
          TP / Lingkup Materi menentukan kolom nilai Sumatif dan bahan kalimat Capaian Kompetensi otomatis.
        </p>
        {!terkirim && (
          <button onClick={() => setForm("baru")} className={`${btnPrimer} ml-auto`}>
            + Tambah TP
          </button>
        )}
      </div>
      <PesanBox pesan={aksi.pesan} />
      <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">TP Ke</th>
              <th className="px-4 py-3 font-medium">Ringkasan TP / Lingkup Materi</th>
              <th className="px-4 py-3 font-medium">Batas Ketercapaian</th>
              <th className="px-4 py-3 font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {data.map((tp) => (
              <tr key={tp.id} className="border-b border-slate-100 last:border-0">
                <td className="px-4 py-2.5 font-medium">{tp.urutan}</td>
                <td className="px-4 py-2.5">{tp.ringkasan_plain}</td>
                <td className="px-4 py-2.5">{tp.batas_ketercapaian}</td>
                <td className="whitespace-nowrap px-4 py-2.5">
                  {!terkirim && (
                    <span className="flex gap-1.5">
                      <button onClick={() => setForm(tp)} className={btnKecil}>
                        Ubah
                      </button>
                      <button onClick={() => void hapus(tp)} className={btnBahaya}>
                        Hapus
                      </button>
                    </span>
                  )}
                </td>
              </tr>
            ))}
            {data.length === 0 && (
              <tr>
                <td colSpan={4} className="px-4 py-6 text-center text-slate-500">
                  Belum ada TP. Tambahkan TP pertama untuk mulai mengisi nilai Sumatif.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>

      {form !== null && (
        <FormTp
          gmkId={gmkId}
          tp={form === "baru" ? null : form}
          urutanBerikut={(data.length ?? 0) + 1}
          onTutup={() => setForm(null)}
          onSimpan={() => {
            setForm(null);
            void reload();
          }}
        />
      )}
    </div>
  );
}

function FormTp({
  gmkId,
  tp,
  urutanBerikut,
  onTutup,
  onSimpan,
}: {
  gmkId: number;
  tp: Tp | null;
  urutanBerikut: number;
  onTutup: () => void;
  onSimpan: () => void;
}) {
  const [urutan, setUrutan] = useState(String(tp?.urutan ?? urutanBerikut));
  const [batas, setBatas] = useState(String(tp?.batas_ketercapaian ?? 75));
  const [html, setHtml] = useState(tp?.ringkasan_html ?? "");
  const aksi = useAksi();

  async function simpan() {
    const hasil = await aksi.jalankan(() =>
      tp
        ? api.put(`/guru/guru-mapel-kelas/${gmkId}/tp/${tp.id}`, {
            ringkasan_html: html,
            batas_ketercapaian: Number(batas),
          })
        : api.post(`/guru/guru-mapel-kelas/${gmkId}/tp`, {
            urutan: Number(urutan),
            ringkasan_html: html,
            batas_ketercapaian: Number(batas),
          })
    );
    if (hasil !== null) onSimpan();
  }

  return (
    <Modal judul={tp ? `Ubah TP Ke-${tp.urutan}` : "Tambah TP / Lingkup Materi"} onTutup={onTutup} lebar="max-w-2xl">
      <div className="space-y-3">
        <div className="grid grid-cols-2 gap-3">
          <Field label="Urutan (TP Ke-)">
            <input type="number" min={1} value={urutan} onChange={(e) => setUrutan(e.target.value)} disabled={!!tp} className={inputCls} />
          </Field>
          <Field label="Batas Ketercapaian">
            <input type="number" min={0} max={100} value={batas} onChange={(e) => setBatas(e.target.value)} className={inputCls} />
          </Field>
        </div>
        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">Ringkasan TP / Lingkup Materi</p>
          <div className="overflow-hidden rounded-lg border border-slate-300">
            <QuillEditor nilaiAwal={tp?.ringkasan_html ?? ""} onChange={setHtml} placeholder="Tulis ringkasan tujuan pembelajaran / lingkup materi…" />
          </div>
        </div>
        <PesanBox pesan={aksi.pesan} />
        <div className="flex justify-end gap-2">
          <button onClick={onTutup} className={btnNetral}>
            Batal
          </button>
          <button onClick={() => void simpan()} disabled={aksi.sibuk} className={btnPrimer}>
            {aksi.sibuk ? "Menyimpan…" : "Simpan TP"}
          </button>
        </div>
      </div>
    </Modal>
  );
}

interface LaporanUpload {
  total_baris: number;
  berhasil: number;
  diperbarui: number;
  gagal: { baris: number; nisn: string; pesan: string }[];
  ganda: { baris: number; nisn: string; pesan: string }[];
}

function TabNilai({ gmkId, terkirim, jenis }: { gmkId: number; terkirim: boolean; jenis: "sumatif" | "sas" }) {
  const [tpId, setTpId] = useState<number | "">("");
  const [isian, setIsian] = useState<Record<number, string>>({});
  const [laporan, setLaporan] = useState<LaporanUpload | null>(null);
  const berkasRef = useRef<HTMLInputElement>(null);
  const aksi = useAksi();

  const { data: daftarTp } = useLoad<Tp[]>(() => api.get(`/guru/guru-mapel-kelas/${gmkId}/tp`), [gmkId]);

  useEffect(() => {
    if (jenis === "sumatif" && tpId === "" && daftarTp && daftarTp.length > 0) {
      setTpId(daftarTp[0].id);
    }
  }, [daftarTp, jenis, tpId]);

  const siap = jenis === "sas" || tpId !== "";
  const { data, error, loading, reload } = useLoad<{ siswa: BarisNilai[] }>(
    () =>
      jenis === "sas"
        ? api.get(`/guru/guru-mapel-kelas/${gmkId}/nilai-sas`)
        : api.get(`/guru/guru-mapel-kelas/${gmkId}/nilai-sumatif?tp_id=${tpId}`),
    [gmkId, jenis, tpId]
  );

  useEffect(() => {
    if (data) {
      const awal: Record<number, string> = {};
      for (const s of data.siswa) awal[s.siswa_id] = s.nilai === null ? "" : String(s.nilai);
      setIsian(awal);
    }
  }, [data]);

  async function simpan() {
    const nilai = Object.entries(isian).map(([siswaId, v]) => ({
      siswa_id: Number(siswaId),
      nilai: v.trim() === "" ? null : Number(v),
    }));
    const hasil = await aksi.jalankan(
      () =>
        jenis === "sas"
          ? api.put(`/guru/guru-mapel-kelas/${gmkId}/nilai-sas`, { nilai })
          : api.put(`/guru/guru-mapel-kelas/${gmkId}/nilai-sumatif`, { tp_id: tpId, nilai }),
      "Nilai disimpan dan nilai rapor dihitung ulang."
    );
    if (hasil !== null) void reload();
  }

  async function unggah(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;
    const form = new FormData();
    form.append("file", file);
    form.append("type", jenis);
    const hasil = await aksi.jalankan(() => api.upload<LaporanUpload>(`/guru/guru-mapel-kelas/${gmkId}/upload`, form));
    if (hasil) {
      setLaporan(hasil);
      void reload();
    }
    e.target.value = "";
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        {jenis === "sumatif" && (
          <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
            TP:
            <select
              value={tpId}
              onChange={(e) => setTpId(Number(e.target.value))}
              className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
            >
              {(daftarTp ?? []).map((tp) => (
                <option key={tp.id} value={tp.id}>
                  TP Ke-{tp.urutan} — {tp.ringkasan_plain.slice(0, 40)}
                </option>
              ))}
            </select>
          </label>
        )}
        <div className="ml-auto flex flex-wrap gap-2">
          <button className={btnNetral} onClick={() => void api.download(`/guru/guru-mapel-kelas/${gmkId}/template?type=${jenis}`, `template-${jenis}.xlsx`)}>
            Unduh Template
          </button>
          {!terkirim && (
            <button className={btnNetral} onClick={() => berkasRef.current?.click()}>
              Unggah Excel
            </button>
          )}
          <button className={btnNetral} onClick={() => void api.download(`/guru/guru-mapel-kelas/${gmkId}/export?type=nilai`, "export-nilai.xlsx")}>
            Export Nilai
          </button>
          <input ref={berkasRef} type="file" accept=".xlsx,.xls" className="hidden" onChange={unggah} />
        </div>
      </div>

      <PesanBox pesan={aksi.pesan} />
      {laporan && (
        <div className="rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-900">
          Hasil unggah: {laporan.berhasil} baris baru, {laporan.diperbarui} diperbarui, {laporan.gagal.length} gagal,{" "}
          {laporan.ganda.length} ganda dari {laporan.total_baris} baris.
          {laporan.gagal.length > 0 && (
            <ul className="mt-1 list-inside list-disc">
              {laporan.gagal.map((g, i) => (
                <li key={i}>
                  Baris {g.baris} (NISN {g.nisn}): {g.pesan}
                </li>
              ))}
            </ul>
          )}
          <button className="ml-2 font-medium underline" onClick={() => setLaporan(null)}>
            Tutup
          </button>
        </div>
      )}

      {!siap ? (
        <div className="rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm">
          Belum ada TP — buat TP dulu di tab TP / Lingkup Materi.
        </div>
      ) : loading ? (
        <Loading />
      ) : error || !data ? (
        <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />
      ) : (
        <>
          <div className="overflow-hidden rounded-2xl bg-white shadow-sm">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-left text-slate-500">
                  <th className="px-4 py-3 font-medium">Siswa</th>
                  <th className="px-4 py-3 font-medium">NISN</th>
                  <th className="w-40 px-4 py-3 font-medium">Nilai (0–100)</th>
                </tr>
              </thead>
              <tbody>
                {data.siswa.map((s) => (
                  <tr key={s.siswa_id} className="border-b border-slate-100 last:border-0">
                    <td className="px-4 py-2">{s.nama}</td>
                    <td className="px-4 py-2 text-slate-500">{s.nisn}</td>
                    <td className="px-4 py-1.5">
                      <input
                        type="number"
                        min={0}
                        max={100}
                        step="0.01"
                        value={isian[s.siswa_id] ?? ""}
                        disabled={terkirim}
                        onChange={(e) => setIsian((v) => ({ ...v, [s.siswa_id]: e.target.value }))}
                        className="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-sm outline-none focus:border-indigo-500 disabled:bg-slate-50"
                        placeholder="—"
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {!terkirim && (
            <button onClick={() => void simpan()} disabled={aksi.sibuk} className={btnPrimer}>
              {aksi.sibuk ? "Menyimpan…" : "Simpan Semua Nilai"}
            </button>
          )}
          <p className="text-xs text-slate-500">Sel yang dikosongkan akan menghapus nilai siswa tersebut.</p>
        </>
      )}
    </div>
  );
}

interface BarisPenilaian {
  siswa_id: number;
  nisn: string;
  nama: string;
  rerata_sumatif: number | null;
  nilai_sas: number | null;
  nilai_rapor: number | null;
  capaian_html: string | null;
  capaian_mode: string;
  status: string;
}

function TabPenilaian({ gmkId, terkirim, onTerkirim }: { gmkId: number; terkirim: boolean; onTerkirim: () => void }) {
  const { data, error, loading, reload } = useLoad<BarisPenilaian[]>(
    () => api.get(`/guru/guru-mapel-kelas/${gmkId}/penilaian`),
    [gmkId]
  );
  const [editCapaian, setEditCapaian] = useState<BarisPenilaian | null>(null);
  const [belumLengkap, setBelumLengkap] = useState<{ siswa_id: number; nama: string; alasan: string[] }[] | null>(null);
  const aksi = useAksi();

  async function kirim() {
    if (!window.confirm("Kirim nilai? Setelah terkirim, nilai terkunci dan hanya admin yang dapat membukanya kembali.")) return;
    setBelumLengkap(null);
    try {
      await api.post(`/guru/guru-mapel-kelas/${gmkId}/kirim`);
      aksi.setPesan({ jenis: "sukses", teks: "Nilai terkirim dan terkunci." });
      onTerkirim();
      void reload();
    } catch (e) {
      if (e instanceof ApiError) {
        const daftar = (e.errors as { siswa_belum_lengkap?: { siswa_id: number; nama: string; alasan: string[] }[] }).siswa_belum_lengkap;
        if (daftar) setBelumLengkap(daftar);
        aksi.setPesan({ jenis: "gagal", teks: e.message });
      }
    }
  }

  async function regenerasi(baris: BarisPenilaian) {
    const hasil = await aksi.jalankan(
      () => api.post(`/guru/guru-mapel-kelas/${gmkId}/penilaian/${baris.siswa_id}/capaian/regenerasi`),
      `Capaian ${baris.nama} dibuat ulang dari nilai terbaru.`
    );
    if (hasil !== null) void reload();
  }

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  const fmt = (v: number | null) => (v === null ? "—" : String(v).replace(".", ","));

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        <PesanBox pesan={aksi.pesan} />
        <button
          className={`${btnNetral} ml-auto`}
          onClick={() => void api.download(`/guru/guru-mapel-kelas/${gmkId}/daftar-nilai.pdf`, "daftar-nilai.pdf")}
        >
          Cetak Daftar Nilai (PDF)
        </button>
      </div>
      {belumLengkap && (
        <div className="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
          <p className="font-semibold">Belum dapat dikirim — siswa berikut belum lengkap:</p>
          <ul className="mt-1 list-inside list-disc">
            {belumLengkap.map((s) => (
              <li key={s.siswa_id}>
                {s.nama} — {s.alasan.join("; ")}
              </li>
            ))}
          </ul>
        </div>
      )}
      <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">Siswa</th>
              <th className="px-4 py-3 font-medium">Rerata Sumatif</th>
              <th className="px-4 py-3 font-medium">SAS</th>
              <th className="px-4 py-3 font-medium">Nilai Rapor</th>
              <th className="px-4 py-3 font-medium">Capaian Kompetensi</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {data.map((b) => (
              <tr key={b.siswa_id} className="border-b border-slate-100 align-top last:border-0">
                <td className="px-4 py-2.5 font-medium">{b.nama}</td>
                <td className="px-4 py-2.5">{fmt(b.rerata_sumatif)}</td>
                <td className="px-4 py-2.5">{fmt(b.nilai_sas)}</td>
                <td className="px-4 py-2.5 font-semibold">{fmt(b.nilai_rapor)}</td>
                <td className="max-w-md px-4 py-2.5 text-slate-700">
                  {b.capaian_html ? (
                    <span dangerouslySetInnerHTML={{ __html: b.capaian_html }} />
                  ) : (
                    "—"
                  )}
                  {b.capaian_mode === "manual" && <Chip teks="manual" warna="biru" />}
                </td>
                <td className="px-4 py-2.5">
                  <Chip
                    teks={b.status === "lengkap" ? "Lengkap" : b.status === "sebagian" ? "Sebagian" : "Kosong"}
                    warna={b.status === "lengkap" ? "hijau" : b.status === "sebagian" ? "kuning" : "abu"}
                  />
                </td>
                <td className="whitespace-nowrap px-4 py-2.5">
                  {!terkirim && (
                    <span className="flex gap-1.5">
                      <button onClick={() => setEditCapaian(b)} className={btnKecil}>
                        Edit Capaian
                      </button>
                      <button onClick={() => void regenerasi(b)} className={btnKecil}>
                        Buat Ulang
                      </button>
                    </span>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {!terkirim && (
        <button onClick={() => void kirim()} className={btnBiru}>
          Kirim Nilai (Kunci)
        </button>
      )}
      {terkirim && <p className="text-sm text-emerald-700">Nilai sudah dikirim dan terkunci.</p>}

      {editCapaian && (
        <FormCapaian
          gmkId={gmkId}
          baris={editCapaian}
          onTutup={() => setEditCapaian(null)}
          onSimpan={() => {
            setEditCapaian(null);
            void reload();
          }}
        />
      )}
    </div>
  );
}

function FormCapaian({
  gmkId,
  baris,
  onTutup,
  onSimpan,
}: {
  gmkId: number;
  baris: BarisPenilaian;
  onTutup: () => void;
  onSimpan: () => void;
}) {
  const [html, setHtml] = useState(baris.capaian_html ?? "");
  const aksi = useAksi();

  async function simpan() {
    const hasil = await aksi.jalankan(
      () => api.put(`/guru/guru-mapel-kelas/${gmkId}/penilaian/${baris.siswa_id}/capaian`, { capaian_html: html }),
      "Capaian disimpan sebagai manual — tidak ditimpa hitung ulang."
    );
    if (hasil !== null) onSimpan();
  }

  return (
    <Modal judul={`Capaian Kompetensi — ${baris.nama}`} onTutup={onTutup} lebar="max-w-2xl">
      <div className="space-y-3">
        <div className="overflow-hidden rounded-lg border border-slate-300">
          <QuillEditor nilaiAwal={baris.capaian_html ?? ""} onChange={setHtml} placeholder="Tulis capaian kompetensi…" />
        </div>
        <PesanBox pesan={aksi.pesan} />
        <div className="flex justify-end gap-2">
          <button onClick={onTutup} className={btnNetral}>
            Batal
          </button>
          <button onClick={() => void simpan()} disabled={aksi.sibuk} className={btnPrimer}>
            {aksi.sibuk ? "Menyimpan…" : "Simpan Capaian"}
          </button>
        </div>
      </div>
    </Modal>
  );
}
