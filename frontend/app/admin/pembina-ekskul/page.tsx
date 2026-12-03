"use client";

import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";

export default function PembinaEkskulPage() {
  const { data: referensi } = useLoad(async () => {
    const [guru, tahunAjaran] = await Promise.all([
      api.get<Baris[]>("/admin/guru?per_page=100"),
      api.get<Baris[]>("/admin/tahun-ajaran?per_page=100"),
    ]);
    return { guru, tahunAjaran };
  });

  const namaRel = (row: Baris, kunci: string) => {
    const rel = row[kunci] as { nama?: string } | null;
    return rel?.nama ?? "—";
  };

  return (
    <div className="space-y-3">
      <p className="text-sm text-slate-600">
        Pembina ekstrakurikuler mengisi keterangan kegiatan siswanya dari panel guru; hasilnya tampil di rapor
        lewat wali kelas. Satu kegiatan pada satu tahun ajaran dibina oleh satu guru.
      </p>
      <CrudPage
        endpoint="/admin/pembina-ekskul"
        judulForm="Pembina Ekstrakurikuler"
        kolom={[
          { key: "kegiatan", label: "Kegiatan" },
          { key: "guru", label: "Pembina", render: (r) => namaRel(r, "guru") },
          { key: "tahun_ajaran", label: "Tahun Ajaran", render: (r) => namaRel(r, "tahunAjaran") },
        ]}
        fields={[
          { key: "kegiatan", label: "Kegiatan Ekstrakurikuler", required: true },
          {
            key: "guru_id",
            label: "Guru Pembina",
            tipe: "select",
            required: true,
            options: (referensi?.guru ?? []).map((g) => ({ value: String(g.id), label: String(g.nama) })),
          },
          {
            key: "tahun_ajaran_id",
            label: "Tahun Ajaran",
            tipe: "select",
            required: true,
            options: (referensi?.tahunAjaran ?? []).map((t) => ({ value: String(t.id), label: String(t.nama) })),
          },
        ]}
      />
    </div>
  );
}
