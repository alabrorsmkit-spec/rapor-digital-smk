"use client";

import { useRef, useState } from "react";
import CrudPage from "@/components/CrudPage";
import { api } from "@/lib/api";
import { btnNetral, Modal } from "@/components/ui";

interface LaporanImpor {
  total_baris: number;
  berhasil: number;
  diperbarui: number;
  gagal: { baris: number; nisn: string; pesan: string }[];
  ganda: { baris: number; nisn: string; pesan: string }[];
}

export default function SiswaAdminPage() {
  const berkasRef = useRef<HTMLInputElement>(null);
  const [laporan, setLaporan] = useState<LaporanImpor | null>(null);
  const [mengimpor, setMengimpor] = useState(false);
  const [reloadKey, setReloadKey] = useState(0);

  async function impor(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;
    setMengimpor(true);
    try {
      const form = new FormData();
      form.append("file", file);
      const hasil = await api.upload<LaporanImpor>("/admin/siswa/import", form);
      setLaporan(hasil);
      setReloadKey((k) => k + 1);
    } catch (err) {
      window.alert(err instanceof Error ? err.message : "Impor gagal");
    } finally {
      setMengimpor(false);
      e.target.value = "";
    }
  }

  return (
    <>
      <input ref={berkasRef} type="file" accept=".xlsx,.xls" className="hidden" onChange={impor} />
      <div key={reloadKey}>
        <CrudPage
          endpoint="/admin/siswa"
          judulForm="Siswa"
          kolom={[
            { key: "nis", label: "NIS" },
            { key: "nisn", label: "NISN" },
            { key: "nama", label: "Nama" },
            {
              key: "jenis_kelamin",
              label: "JK",
              render: (r) => (r.jenis_kelamin === "L" ? "Laki-laki" : "Perempuan"),
            },
          ]}
          fields={[
            { key: "nis", label: "NIS" },
            { key: "nisn", label: "NISN", required: true },
            { key: "nama", label: "Nama Siswa", required: true },
            {
              key: "jenis_kelamin",
              label: "Jenis Kelamin",
              tipe: "select",
              required: true,
              options: [
                { value: "L", label: "Laki-laki" },
                { value: "P", label: "Perempuan" },
              ],
            },
            { key: "tempat_lahir", label: "Tempat Lahir", grup: "Identitas Siswa" },
            { key: "tanggal_lahir", label: "Tanggal Lahir", tipe: "date" },
            {
              key: "agama",
              label: "Agama",
              tipe: "select",
              options: [
                { value: "Islam", label: "Islam" },
                { value: "Kristen Protestan", label: "Kristen Protestan" },
                { value: "Katolik", label: "Katolik" },
                { value: "Hindu", label: "Hindu" },
                { value: "Buddha", label: "Buddha" },
                { value: "Konghucu", label: "Konghucu" },
              ],
            },
            { key: "alamat", label: "Alamat", penuh: true },
            { key: "nama_ayah", label: "Nama Ayah", grup: "Data Orang Tua / Wali" },
            { key: "pekerjaan_ayah", label: "Pekerjaan Ayah" },
            { key: "nama_ibu", label: "Nama Ibu" },
            { key: "pekerjaan_ibu", label: "Pekerjaan Ibu" },
            { key: "nama_wali", label: "Nama Wali" },
            { key: "pekerjaan_wali", label: "Pekerjaan Wali" },
            { key: "telepon_ortu", label: "Telepon Orang Tua/Wali" },
          ]}
          toolbar={() => (
            <>
              <button className={btnNetral} onClick={() => void api.download("/admin/siswa/template", "template-siswa.xlsx")}>
                Unduh Template
              </button>
              <button className={btnNetral} disabled={mengimpor} onClick={() => berkasRef.current?.click()}>
                {mengimpor ? "Mengimpor…" : "Impor Excel"}
              </button>
              <button className={btnNetral} onClick={() => void api.download("/admin/siswa/export", "data-siswa.xlsx")}>
                Export Excel
              </button>
            </>
          )}
        />
      </div>

      {laporan && (
        <Modal judul="Hasil Impor Siswa" onTutup={() => setLaporan(null)}>
          <div className="space-y-3 text-sm">
            <p>
              Total {laporan.total_baris} baris — <strong>{laporan.berhasil}</strong> siswa baru,{" "}
              <strong>{laporan.diperbarui}</strong> diperbarui, <strong>{laporan.gagal.length}</strong> gagal,{" "}
              <strong>{laporan.ganda.length}</strong> ganda.
            </p>
            {laporan.gagal.length > 0 && (
              <div>
                <p className="font-semibold text-red-700">Gagal:</p>
                <ul className="mt-1 list-inside list-disc text-slate-700">
                  {laporan.gagal.map((g, i) => (
                    <li key={i}>
                      Baris {g.baris} (NISN {g.nisn || "—"}): {g.pesan}
                    </li>
                  ))}
                </ul>
              </div>
            )}
            {laporan.ganda.length > 0 && (
              <div>
                <p className="font-semibold text-amber-700">Ganda (dilewati):</p>
                <ul className="mt-1 list-inside list-disc text-slate-700">
                  {laporan.ganda.map((g, i) => (
                    <li key={i}>
                      Baris {g.baris} (NISN {g.nisn}): {g.pesan}
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        </Modal>
      )}
    </>
  );
}
