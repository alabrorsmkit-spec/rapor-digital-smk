"use client";

import { useState } from "react";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";
import { btnNetral, Chip, ErrorBox, Loading } from "@/components/ui";

interface BarisLog {
  id: number;
  waktu: string | null;
  pengguna: string | null;
  username: string | null;
  aksi: string;
  entitas: string | null;
  entitas_id: number | null;
  detail: Record<string, unknown> | null;
}

interface Resp {
  data: BarisLog[];
  meta: { total?: number; current_page?: number; last_page?: number };
}

const LABEL_AKSI: Record<string, string> = {
  "nilai.kirim": "Kirim Nilai",
  "nilai.reopen": "Buka Kembali Nilai",
};

export default function AuditLogPage() {
  const [aksi, setAksi] = useState("");
  const [halaman, setHalaman] = useState(1);

  const { data, error, loading, reload } = useLoad<Resp>(async () => {
    const q = new URLSearchParams({ page: String(halaman), per_page: "25" });
    if (aksi) q.set("aksi", aksi);
    const hasil = await api.getMeta<BarisLog[]>(`/admin/audit-log?${q.toString()}`);
    return { data: hasil.data, meta: hasil.meta as Resp["meta"] };
  }, [aksi, halaman]);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <h2 className="text-lg font-semibold">Audit Log</h2>
        <p className="text-sm text-slate-500">Riwayat pengiriman nilai dan pembukaan kembali oleh admin.</p>
        <select
          value={aksi}
          onChange={(e) => {
            setAksi(e.target.value);
            setHalaman(1);
          }}
          className="ml-auto rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        >
          <option value="">Semua aksi</option>
          <option value="nilai.kirim">Kirim Nilai</option>
          <option value="nilai.reopen">Buka Kembali Nilai</option>
        </select>
      </div>

      {loading ? (
        <Loading />
      ) : error || !data ? (
        <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />
      ) : (
        <>
          <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-200 text-left text-slate-500">
                  <th className="px-4 py-3 font-medium">Waktu</th>
                  <th className="px-4 py-3 font-medium">Pengguna</th>
                  <th className="px-4 py-3 font-medium">Aksi</th>
                  <th className="px-4 py-3 font-medium">Rincian</th>
                </tr>
              </thead>
              <tbody>
                {data.data.map((b) => (
                  <tr key={b.id} className="border-b border-slate-100 align-top last:border-0">
                    <td className="whitespace-nowrap px-4 py-2.5 text-slate-600">
                      {b.waktu ? new Date(b.waktu).toLocaleString("id-ID") : "—"}
                    </td>
                    <td className="px-4 py-2.5">
                      {b.pengguna ?? "—"}
                      {b.username && <span className="block text-xs text-slate-400">{b.username}</span>}
                    </td>
                    <td className="px-4 py-2.5">
                      <Chip teks={LABEL_AKSI[b.aksi] ?? b.aksi} warna={b.aksi === "nilai.reopen" ? "kuning" : "hijau"} />
                    </td>
                    <td className="px-4 py-2.5 text-slate-600">
                      {b.detail?.alasan ? (
                        <>Alasan: {String(b.detail.alasan)}</>
                      ) : b.entitas ? (
                        <>
                          {b.entitas} #{b.entitas_id}
                        </>
                      ) : (
                        "—"
                      )}
                    </td>
                  </tr>
                ))}
                {data.data.length === 0 && (
                  <tr>
                    <td colSpan={4} className="px-4 py-6 text-center text-slate-500">
                      Belum ada catatan audit.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
          <div className="flex items-center gap-2 text-sm">
            <button
              className={btnNetral}
              disabled={halaman <= 1}
              onClick={() => setHalaman((h) => h - 1)}
            >
              ← Sebelumnya
            </button>
            <span className="text-slate-600">
              Halaman {data.meta.current_page ?? halaman} dari {data.meta.last_page ?? 1} — total{" "}
              {data.meta.total ?? data.data.length} catatan
            </span>
            <button
              className={btnNetral}
              disabled={(data.meta.last_page ?? 1) <= halaman}
              onClick={() => setHalaman((h) => h + 1)}
            >
              Berikutnya →
            </button>
          </div>
        </>
      )}
    </div>
  );
}
