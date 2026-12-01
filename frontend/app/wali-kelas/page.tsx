"use client";

import Link from "next/link";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";
import { Chip, ErrorBox, Loading } from "@/components/ui";
import type { KelasSaya } from "./layout";

export default function WaliBeranda() {
  const { data, error, loading, reload } = useLoad<KelasSaya[]>(() => api.get("/wali-kelas/kelas-saya"));

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">
        Pantau guru yang belum mengirim nilai di kelas walian Anda. Rapor baru dapat dicetak setelah
        semua mata pelajaran terkirim.
      </p>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {data.map((k) => (
          <Link
            key={k.kelas_id}
            href={`/wali-kelas/kelas/${k.kelas_id}`}
            className="rounded-2xl bg-white p-5 shadow-sm hover:ring-2 hover:ring-emerald-500"
          >
            <p className="text-lg font-semibold">{k.nama}</p>
            <p className="mt-1 text-sm text-slate-600">
              {k.jumlah_siswa} siswa — {k.mapel_terkirim}/{k.total_mapel} mapel terkirim ({k.persen_terkirim}%)
            </p>
            <div className="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100">
              <div className="h-full bg-emerald-600" style={{ width: `${k.persen_terkirim}%` }} />
            </div>
            <div className="mt-3">
              <Chip
                teks={k.rapor_cetak_terkunci ? "Rapor terkunci" : "Rapor siap cetak"}
                warna={k.rapor_cetak_terkunci ? "merah" : "hijau"}
              />
            </div>
          </Link>
        ))}
        {data.length === 0 && (
          <div className="rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm">
            Anda belum ditetapkan sebagai wali kelas pada tahun ajaran konteks ini.
          </div>
        )}
      </div>
    </div>
  );
}
