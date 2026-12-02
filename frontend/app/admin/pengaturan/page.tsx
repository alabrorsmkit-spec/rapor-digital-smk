"use client";

import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnPrimer, ErrorBox, Field, inputCls, Loading, PesanBox } from "@/components/ui";

interface Pengaturan {
  nama_sekolah: string;
  alamat_sekolah: string;
  kepala_sekolah: string;
  nip_kepala_sekolah: string;
  tempat_rapor: string;
  tanggal_rapor: string;
  predikat_sangat_baik: number;
  predikat_baik: number;
  predikat_cukup: number;
  batas_ketercapaian_bawaan: number;
}

const KARTU = "rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5";

export default function PengaturanPage() {
  const { data, error, loading, reload } = useLoad<Pengaturan>(() => api.get("/admin/pengaturan"));
  const aksi = useAksi();
  const [form, setForm] = useState<Record<string, string>>({});

  useEffect(() => {
    if (data) {
      setForm({
        nama_sekolah: data.nama_sekolah ?? "",
        alamat_sekolah: data.alamat_sekolah ?? "",
        kepala_sekolah: data.kepala_sekolah ?? "",
        nip_kepala_sekolah: data.nip_kepala_sekolah ?? "",
        tempat_rapor: data.tempat_rapor ?? "",
        tanggal_rapor: data.tanggal_rapor ?? "",
        predikat_sangat_baik: String(data.predikat_sangat_baik),
        predikat_baik: String(data.predikat_baik),
        predikat_cukup: String(data.predikat_cukup),
        batas_ketercapaian_bawaan: String(data.batas_ketercapaian_bawaan),
      });
    }
  }, [data]);

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  const ubah = (kunci: string) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) =>
    setForm((f) => ({ ...f, [kunci]: e.target.value }));

  async function simpan(e: React.FormEvent) {
    e.preventDefault();
    const angka = (k: string) => Number(String(form[k]).replace(",", "."));
    const payload = {
      nama_sekolah: form.nama_sekolah.trim(),
      alamat_sekolah: form.alamat_sekolah.trim() || null,
      kepala_sekolah: form.kepala_sekolah.trim() || null,
      nip_kepala_sekolah: form.nip_kepala_sekolah.trim() || null,
      tempat_rapor: form.tempat_rapor.trim() || null,
      tanggal_rapor: form.tanggal_rapor || null,
      predikat_sangat_baik: angka("predikat_sangat_baik"),
      predikat_baik: angka("predikat_baik"),
      predikat_cukup: angka("predikat_cukup"),
      batas_ketercapaian_bawaan: angka("batas_ketercapaian_bawaan"),
    };
    const hasil = await aksi.jalankan(() => api.put("/admin/pengaturan", payload), "Pengaturan disimpan.");
    if (hasil) void reload();
  }

  return (
    <form onSubmit={simpan} className="max-w-3xl space-y-4">
      <div className={KARTU}>
        <h2 className="font-semibold text-slate-800">Identitas Sekolah</h2>
        <p className="mt-1 text-sm text-slate-500">Muncul pada kop lembar rapor yang dicetak.</p>
        <div className="mt-4 space-y-4">
          <Field label="Nama Sekolah">
            <input required value={form.nama_sekolah ?? ""} onChange={ubah("nama_sekolah")} className={inputCls} />
          </Field>
          <Field label="Alamat Sekolah">
            <textarea
              value={form.alamat_sekolah ?? ""}
              onChange={ubah("alamat_sekolah")}
              rows={2}
              className={inputCls}
              placeholder="Jalan, desa/kelurahan, kecamatan, kabupaten"
            />
          </Field>
        </div>
      </div>

      <div className={KARTU}>
        <h2 className="font-semibold text-slate-800">Kepala Sekolah &amp; Tanda Tangan Rapor</h2>
        <p className="mt-1 text-sm text-slate-500">
          Nama kepala sekolah tercetak di blok “Mengetahui, Kepala Sekolah”; tempat dan tanggal tercetak di atas
          tanda tangan wali kelas.
        </p>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <Field label="Nama Kepala Sekolah">
            <input
              value={form.kepala_sekolah ?? ""}
              onChange={ubah("kepala_sekolah")}
              className={inputCls}
              placeholder="Nama lengkap beserta gelar"
            />
          </Field>
          <Field label="NIP Kepala Sekolah">
            <input
              value={form.nip_kepala_sekolah ?? ""}
              onChange={ubah("nip_kepala_sekolah")}
              className={inputCls}
              placeholder="Boleh dikosongkan"
            />
          </Field>
          <Field label="Tempat Penerbitan Rapor">
            <input
              value={form.tempat_rapor ?? ""}
              onChange={ubah("tempat_rapor")}
              className={inputCls}
              placeholder="Nama kota/kabupaten"
            />
          </Field>
          <Field label="Tanggal Penerbitan Rapor">
            <input type="date" value={form.tanggal_rapor ?? ""} onChange={ubah("tanggal_rapor")} className={inputCls} />
          </Field>
        </div>
      </div>

      <div className={KARTU}>
        <h2 className="font-semibold text-slate-800">Predikat &amp; Ketercapaian</h2>
        <p className="mt-1 text-sm text-slate-500">
          Nilai rapor di atau di atas batas menjadi predikatnya. Urutan wajib menurun: Sangat Baik &gt; Baik &gt;
          Cukup; di bawah Cukup menjadi “Perlu Bimbingan”. Perubahan predikat berlaku untuk tampilan dan cetak
          rapor berikutnya.
        </p>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <Field label="Sangat Baik — nilai minimal">
            <input required type="number" min={0} max={100} step="0.01" value={form.predikat_sangat_baik ?? ""} onChange={ubah("predikat_sangat_baik")} className={inputCls} />
          </Field>
          <Field label="Baik — nilai minimal">
            <input required type="number" min={0} max={100} step="0.01" value={form.predikat_baik ?? ""} onChange={ubah("predikat_baik")} className={inputCls} />
          </Field>
          <Field label="Cukup — nilai minimal">
            <input required type="number" min={0} max={100} step="0.01" value={form.predikat_cukup ?? ""} onChange={ubah("predikat_cukup")} className={inputCls} />
          </Field>
          <Field label="Batas ketercapaian bawaan (TP baru)">
            <input required type="number" min={0} max={100} step="0.01" value={form.batas_ketercapaian_bawaan ?? ""} onChange={ubah("batas_ketercapaian_bawaan")} className={inputCls} />
          </Field>
        </div>
        <p className="mt-3 text-xs text-slate-400">
          Batas ketercapaian bawaan hanya berlaku untuk Tujuan Pembelajaran yang dibuat sesudahnya; TP yang sudah
          ada mempertahankan batasnya masing-masing.
        </p>
      </div>

      <div className="flex items-center gap-3">
        <button type="submit" disabled={aksi.sibuk} className={btnPrimer}>
          {aksi.sibuk ? "Menyimpan…" : "Simpan Pengaturan"}
        </button>
        <PesanBox pesan={aksi.pesan} />
      </div>
    </form>
  );
}
