"use client";

import Link from "next/link";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";
import { Chip, ErrorBox, Loading, warnaStatusKirim } from "@/components/ui";
import type { KelompokMapel } from "./layout";

const LABEL_STATUS: Record<string, string> = {
  belum: "Belum Upload",
  sebagian: "Sebagian",
  lengkap: "Lengkap — Belum Dikirim",
  terkirim: "Sudah Upload",
};

interface Pengingat {
  id: number;
  pesan: string | null;
  dari: string;
  mapel: string | null;
  kelas: string | null;
  semester: string | null;
  dibuat_pada: string | null;
}

export default function GuruBeranda() {
  const { data, error, loading, reload } = useLoad<KelompokMapel[]>(() => api.get("/guru/kelas-anda"));
  const { data: pengingat } = useLoad<Pengingat[]>(() => api.get("/guru/pengingat"));

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-4">
      {pengingat && pengingat.length > 0 && (
        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
          <h2 className="font-semibold text-amber-900">Pengingat untuk Anda</h2>
          <ul className="mt-2 space-y-2 text-sm text-amber-900">
            {pengingat.map((p) => (
              <li key={p.id} className="rounded-xl bg-white/70 px-3 py-2">
                <span className="font-medium">
                  {p.mapel ?? "Nilai"} — {p.kelas ?? ""}
                </span>{" "}
                dari {p.dari}
                {p.dibuat_pada && (
                  <span className="text-amber-700"> ({new Date(p.dibuat_pada).toLocaleDateString("id-ID")})</span>
                )}
                {p.pesan && <span className="block text-amber-800">{p.pesan}</span>}
              </li>
            ))}
          </ul>
        </div>
      )}
      <p className="text-sm text-slate-600">
        Pilih kelas dari menu mata pelajaran di kiri, atau dari kartu di bawah. Status nilai dihitung
        dari kelengkapan Sumatif dan SAS setiap siswa.
      </p>
      {data.map((k) => (
        <div key={k.mapel.id} className="rounded-2xl bg-white p-5 shadow-sm">
          <h2 className="font-semibold">{k.mapel.nama}</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {k.kelas_list.map((c) => (
              <Link
                key={c.gmk_id}
                href={`/guru/pengampu/${c.gmk_id}`}
                className="rounded-xl border border-slate-200 p-4 hover:border-emerald-500 hover:bg-emerald-50"
              >
                <p className="font-medium">{c.kelas}</p>
                <div className="mt-2">
                  <Chip teks={LABEL_STATUS[c.status_nilai] ?? c.status_nilai} warna={warnaStatusKirim(c.status_nilai)} />
                </div>
              </Link>
            ))}
          </div>
        </div>
      ))}
      {data.length === 0 && (
        <div className="rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm">
          Belum ada pengampu untuk Anda pada konteks ini. Hubungi admin bila ini tidak sesuai.
        </div>
      )}
    </div>
  );
}
