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
    { label: "Guru", nilai: data.jumlah_guru, tile: "bg-sky-100 text-sky-700", huruf: "G" },
    { label: "Siswa", nilai: data.jumlah_siswa, tile: "bg-emerald-100 text-emerald-700", huruf: "S" },
    { label: "Kelas", nilai: data.jumlah_kelas, tile: "bg-amber-100 text-amber-700", huruf: "K" },
    { label: "Mata Pelajaran", nilai: data.jumlah_mapel, tile: "bg-violet-100 text-violet-700", huruf: "M" },
  ];

  return (
    <div className="space-y-4">
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {kartu.map((k) => (
          <div key={k.label} className="flex items-center gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-900/5">
            <span className={`grid h-12 w-12 shrink-0 place-items-center rounded-2xl text-lg font-bold ${k.tile}`}>{k.huruf}</span>
            <span>
              <span className="block text-sm text-slate-500">{k.label}</span>
              <span className="block text-3xl font-bold text-slate-800">{k.nilai}</span>
            </span>
          </div>
        ))}
      </div>
      <div className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-900/5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="font-semibold">Pengiriman Nilai Semester Ini</h2>
          <Chip
            teks={`${data.pengampu.terkirim} dari ${data.pengampu.total} pengampu terkirim`}
            warna={data.pengampu.persen_terkirim === 100 ? "hijau" : "kuning"}
          />
        </div>
        <div className="mt-3 h-3 overflow-hidden rounded-full bg-slate-100">
          <div
            className="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500"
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
