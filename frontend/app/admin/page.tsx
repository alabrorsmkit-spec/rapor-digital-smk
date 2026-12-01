"use client";

import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";
import { Chip, ErrorBox, Loading } from "@/components/ui";

interface Dashboard {
  konteks: { tahun_ajaran_id: number; semester: string };
  jumlah_guru: number;
  jumlah_siswa: number;
  jumlah_kelas: number;
  jumlah_mapel: number;
  pengampu: { total: number; terkirim: number; persen_terkirim: number };
}

export default function AdminBeranda() {
  const { data, error, loading, reload } = useLoad<Dashboard>(() => api.get("/admin/dashboard"));

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  const kartu = [
    { label: "Guru", nilai: data.jumlah_guru },
    { label: "Siswa", nilai: data.jumlah_siswa },
    { label: "Kelas", nilai: data.jumlah_kelas },
    { label: "Mata Pelajaran", nilai: data.jumlah_mapel },
  ];

  return (
    <div className="space-y-4">
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {kartu.map((k) => (
          <div key={k.label} className="rounded-2xl bg-white p-5 shadow-sm">
            <p className="text-sm text-slate-500">{k.label}</p>
            <p className="mt-1 text-3xl font-bold">{k.nilai}</p>
          </div>
        ))}
      </div>
      <div className="rounded-2xl bg-white p-5 shadow-sm">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="font-semibold">Pengiriman Nilai Semester Ini</h2>
          <Chip
            teks={`${data.pengampu.terkirim} dari ${data.pengampu.total} pengampu terkirim`}
            warna={data.pengampu.persen_terkirim === 100 ? "hijau" : "kuning"}
          />
        </div>
        <div className="mt-3 h-3 overflow-hidden rounded-full bg-slate-100">
          <div
            className="h-full rounded-full bg-emerald-600"
            style={{ width: `${data.pengampu.persen_terkirim}%` }}
          />
        </div>
        <p className="mt-2 text-sm text-slate-600">
          {data.pengampu.persen_terkirim}% terkirim. Rincian per kelas ada di menu Monitoring Nilai.
        </p>
      </div>
    </div>
  );
}
