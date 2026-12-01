"use client";

import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { btnKecil, Chip } from "@/components/ui";

export default function TahunAjaranPage() {
  return (
    <CrudPage
      endpoint="/admin/tahun-ajaran"
      judulForm="Tahun Ajaran"
      kolom={[
        { key: "nama", label: "Tahun Ajaran" },
        {
          key: "is_active",
          label: "Status",
          render: (r: Baris) =>
            r.is_active ? <Chip teks="Aktif" warna="hijau" /> : <Chip teks="Nonaktif" warna="abu" />,
        },
      ]}
      fields={[{ key: "nama", label: "Nama (format 2026/2027)", required: true }]}
      aksiBaris={(row, reload) =>
        !row.is_active ? (
          <button
            className={btnKecil}
            onClick={async () => {
              if (!window.confirm(`Aktifkan tahun ajaran ${String(row.nama)}?`)) return;
              await api.post(`/admin/tahun-ajaran/${row.id}/aktifkan`);
              reload();
            }}
          >
            Aktifkan
          </button>
        ) : null
      }
    />
  );
}
