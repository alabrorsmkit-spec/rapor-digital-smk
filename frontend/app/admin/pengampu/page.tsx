"use client";

import { useState } from "react";
import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnKecil, Chip, Field, inputCls, Modal, PesanBox, btnNetral, btnPrimer, warnaStatusKirim } from "@/components/ui";

export default function PengampuPage() {
  const [reopenUntuk, setReopenUntuk] = useState<Baris | null>(null);
  const [alasan, setAlasan] = useState("");
  const aksi = useAksi();

  const { data: referensi } = useLoad(async () => {
    const [guru, mapel, kelas] = await Promise.all([
      api.get<Baris[]>("/admin/guru?per_page=100"),
      api.get<Baris[]>("/admin/mapel?per_page=100"),
      api.get<Baris[]>("/admin/kelas?per_page=100"),
    ]);
    return { guru, mapel, kelas };
  });

  const namaRel = (row: Baris, kunci: string) => {
    const rel = row[kunci] as { nama?: string } | null;
    return rel?.nama ?? "—";
  };

  async function kirimPengingat(row: Baris) {
    await aksi.jalankan(
      () => api.post(`/admin/guru-mapel-kelas/${row.id}/pengingat`, {}),
      `Pengingat terkirim ke ${namaRel(row, "guru")} (${namaRel(row, "mapel")}).`
    );
  }

  async function simpanReopen() {
    if (!reopenUntuk) return;
    const hasil = await aksi.jalankan(
      () => api.post(`/admin/guru-mapel-kelas/${reopenUntuk.id}/reopen`, { alasan }),
      "Nilai dibuka kembali (status draft) dan tercatat di audit log."
    );
    if (hasil !== null) {
      setReopenUntuk(null);
      setAlasan("");
      window.location.reload();
    }
  }

  return (
    <>
      <PesanBox pesan={aksi.pesan} />
      <CrudPage
        endpoint="/admin/guru-mapel-kelas"
        judulForm="Pengampu"
        kolom={[
          { key: "guru", label: "Guru", render: (r) => namaRel(r, "guru") },
          { key: "mapel", label: "Mapel", render: (r) => namaRel(r, "mapel") },
          { key: "kelas", label: "Kelas", render: (r) => namaRel(r, "kelas") },
          { key: "semester", label: "Semester", render: (r) => (r.semester === "ganjil" ? "Ganjil" : "Genap") },
          {
            key: "bobot",
            label: "Bobot S : SAS",
            render: (r) => `${String(r.bobot_sumatif)} : ${String(r.bobot_sas)}`,
          },
          {
            key: "status_kirim",
            label: "Status",
            render: (r) => (
              <Chip
                teks={r.status_kirim === "terkirim" ? "Sudah Upload" : "Draft"}
                warna={warnaStatusKirim(r.status_kirim === "terkirim" ? "sudah_upload" : "belum_upload")}
              />
            ),
          },
        ]}
        fields={[
          {
            key: "guru_id",
            grup: "Pengampu",
            label: "Guru",
            tipe: "select",
            required: true,
            options: (referensi?.guru ?? []).map((g) => ({ value: String(g.id), label: String(g.nama) })),
          },
          {
            key: "mapel_id",
            grup: "Pengampu",
            label: "Mata Pelajaran",
            tipe: "select",
            required: true,
            options: (referensi?.mapel ?? []).map((m) => ({ value: String(m.id), label: String(m.nama) })),
          },
          {
            key: "kelas_id",
            grup: "Pengampu",
            label: "Kelas (tahun ajaran mengikuti kelas)",
            tipe: "select",
            required: true,
            options: (referensi?.kelas ?? []).map((k) => ({ value: String(k.id), label: String(k.nama) })),
          },
          {
            key: "semester",
            grup: "Pengampu",
            label: "Semester",
            tipe: "select",
            required: true,
            options: [
              { value: "ganjil", label: "Ganjil" },
              { value: "genap", label: "Genap" },
            ],
          },
          { key: "jam_per_minggu", label: "Jam per Minggu", tipe: "number", grup: "Pengaturan Nilai" },
          { key: "bobot_sumatif", label: "Bobot Sumatif", tipe: "number", grup: "Pengaturan Nilai" },
          { key: "bobot_sas", label: "Bobot SAS", tipe: "number", grup: "Pengaturan Nilai" },
        ]}
        aksiBaris={(row) => (
          <>
            <button className={btnKecil} onClick={() => void kirimPengingat(row)}>
              Ingatkan
            </button>
            {row.status_kirim === "terkirim" && (
              <button className={btnKecil} onClick={() => setReopenUntuk(row)}>
                Buka Kembali
              </button>
            )}
          </>
        )}
      />

      {reopenUntuk && (
        <Modal judul="Buka Kembali Nilai Terkirim" onTutup={() => setReopenUntuk(null)}>
          <div className="space-y-3">
            <p className="text-sm text-slate-600">
              Pengampu {namaRel(reopenUntuk, "mapel")} — {namaRel(reopenUntuk, "guru")} akan kembali ke status
              draft dan dapat diubah gurunya. Alasan wajib diisi dan tercatat di audit log.
            </p>
            <Field label="Alasan membuka kembali">
              <input value={alasan} onChange={(e) => setAlasan(e.target.value)} className={inputCls} placeholder="Mis. Ada nilai salah input" />
            </Field>
            <PesanBox pesan={aksi.pesan} />
            <div className="flex justify-end gap-2">
              <button onClick={() => setReopenUntuk(null)} className={btnNetral}>
                Batal
              </button>
              <button onClick={() => void simpanReopen()} disabled={!alasan.trim() || aksi.sibuk} className={btnPrimer}>
                Buka Kembali
              </button>
            </div>
          </div>
        </Modal>
      )}
    </>
  );
}
