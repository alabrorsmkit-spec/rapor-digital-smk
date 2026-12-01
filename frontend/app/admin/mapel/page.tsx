"use client";

import CrudPage from "@/components/CrudPage";

export default function MapelPage() {
  return (
    <CrudPage
      endpoint="/admin/mapel"
      judulForm="Mata Pelajaran"
      kolom={[
        { key: "kode", label: "Kode" },
        { key: "nama", label: "Mata Pelajaran" },
        { key: "kelompok", label: "Kelompok" },
      ]}
      fields={[
        { key: "kode", label: "Kode (mis. ASJ)", required: true },
        { key: "nama", label: "Nama Mata Pelajaran", required: true },
        {
          key: "kelompok",
          label: "Kelompok",
          tipe: "select",
          options: [
            { value: "Umum", label: "Umum" },
            { value: "Kejuruan", label: "Kejuruan" },
            { value: "Muatan Lokal", label: "Muatan Lokal" },
          ],
        },
      ]}
    />
  );
}
