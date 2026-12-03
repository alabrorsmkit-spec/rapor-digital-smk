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
    { label: "Guru", nilai: data.jumlah_guru, tile: "bg-rose-100 text-rose-600", huruf: "G" },
    { label: "Siswa", nilai: data.jumlah_siswa, tile: "bg-sky-100 text-sky-600", huruf: "S" },
    { label: "Kelas", nilai: data.jumlah_kelas, tile: "bg-orange-100 text-orange-600", huruf: "K" },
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
            className="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"
            style={{ width: `${data.pengampu.persen_terkirim}%` }}
          />
        </div>
        <p className="mt-2 text-sm text-slate-600">
          {data.pengampu.persen_terkirim}% terkirim. Rincian per kelas ada di menu Monitoring Nilai.
        </p>
      </div>
      <KartuAktivitas />
    </div>
  );
}

interface BarisAktivitas {
  id: number;
  waktu: string | null;
  nama: string;
  username: string;
  peran: string | null;
  keterangan: string;
  berhasil: boolean;
  ip_address: string | null;
}

function waktuLalu(iso: string | null): string {
  if (!iso) return "-";
  const detik = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));
  if (detik < 60) return "baru saja";
  const menit = Math.floor(detik / 60);
  if (menit < 60) return `${menit} menit lalu`;
  const jam = Math.floor(menit / 60);
  if (jam < 24) return `${jam} jam lalu`;
  const hari = Math.floor(jam / 24);
  if (hari < 30) return `${hari} hari lalu`;
  return new Date(iso).toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
}

function KartuAktivitas() {
  const { data, error, loading } = useLoad<BarisAktivitas[]>(async () => {
    const hasil = await api.getMeta<BarisAktivitas[]>("/admin/aktivitas?per_page=10");
    return hasil.data;
  });

  return (
    <div className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-900/5">
      <h2 className="font-semibold">Aktivitas Login Terakhir</h2>
      {loading && <p className="mt-3 text-sm text-slate-500">Memuat…</p>}
      {error && <p className="mt-3 text-sm text-red-600">{error}</p>}
      {data && data.length === 0 && <p className="mt-3 text-sm text-slate-500">Belum ada aktivitas tercatat.</p>}
      {data && data.length > 0 && (
        <div className="mt-3 overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-200 text-left text-slate-500">
                <th className="py-2 pr-3 font-medium">Pengguna</th>
                <th className="py-2 pr-3 font-medium">Peran</th>
                <th className="py-2 pr-3 font-medium">Aktivitas</th>
                <th className="py-2 pr-3 font-medium">IP</th>
                <th className="py-2 font-medium">Waktu</th>
              </tr>
            </thead>
            <tbody>
              {data.map((a) => (
                <tr key={a.id} className="border-b border-slate-100 last:border-0">
                  <td className="py-2 pr-3 font-medium">{a.nama}</td>
                  <td className="py-2 pr-3">{a.peran ?? "-"}</td>
                  <td className="py-2 pr-3">
                    <Chip teks={a.keterangan} warna={a.berhasil ? "hijau" : "merah"} />
                  </td>
                  <td className="py-2 pr-3 text-slate-500">{a.ip_address ?? "-"}</td>
                  <td className="py-2 text-slate-500">{waktuLalu(a.waktu)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
