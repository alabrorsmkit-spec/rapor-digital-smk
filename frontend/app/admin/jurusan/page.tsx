"use client";

import CrudPage from "@/components/CrudPage";

export default function JurusanPage() {
  return (
    <CrudPage
      endpoint="/admin/jurusan"
      judulForm="Jurusan"
      kolom={[
        { key: "kode", label: "Kode" },
        { key: "nama", label: "Nama Jurusan" },
      ]}
      fields={[
        { key: "kode", label: "Kode (mis. TKJ)", required: true },
        { key: "nama", label: "Nama Jurusan", required: true },
      ]}
    />
  );
}
