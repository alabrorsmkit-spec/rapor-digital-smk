"use client";

import type { ReactNode } from "react";
import AuthGate from "@/components/AuthGate";
import DashboardShell, { type MenuItem } from "@/components/DashboardShell";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";

export interface KelompokMapel {
  mapel: { id: number; kode: string; nama: string };
  kelas_list: { gmk_id: number; kelas: string; status_nilai: string; status_kirim: string }[];
}

const PALET = ["violet", "sky", "emerald", "orange", "rose", "blue", "teal", "amber", "fuchsia", "indigo"];

const BADGE: Record<string, string> = {
  belum: "○",
  sebagian: "◐",
  lengkap: "●",
  terkirim: "✓",
};

export default function GuruLayout({ children }: { children: ReactNode }) {
  const { data } = useLoad<KelompokMapel[]>(() => api.get("/guru/kelas-anda"));
  const { data: penugasanEkskul } = useLoad<{ id: number }[]>(() => api.get("/guru/ekskul"));

  const menu: MenuItem[] = [
    { label: "Beranda", href: "/guru", ikon: "beranda", warna: "indigo" },
    ...((penugasanEkskul ?? []).length > 0
      ? [
          { label: "Tugas Tambahan", seksi: true },
          { label: "Pembina Ekstrakurikuler", href: "/guru/ekskul", ikon: "buku", warna: "rose" },
        ]
      : []),
    ...((data ?? []).length > 0 ? [{ label: "Mata Pelajaran", seksi: true }] : []),
    ...(data ?? []).map((k, i) => ({
      label: k.mapel.nama,
      ikon: "buku",
      warna: PALET[i % PALET.length],
      children: k.kelas_list.map((c) => ({
        label: c.kelas,
        href: `/guru/pengampu/${c.gmk_id}`,
        badge: BADGE[c.status_nilai] ?? "",
        ikon: "kotak",
        warna: PALET[i % PALET.length],
      })),
    })),
  ];

  return (
    <AuthGate peran="guru">
      <DashboardShell judul="Panel Guru" menu={menu} peranAktif="guru">
        {children}
      </DashboardShell>
    </AuthGate>
  );
}
