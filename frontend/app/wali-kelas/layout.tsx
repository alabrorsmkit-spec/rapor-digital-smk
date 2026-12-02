"use client";

import type { ReactNode } from "react";
import AuthGate from "@/components/AuthGate";
import DashboardShell, { type MenuItem } from "@/components/DashboardShell";
import { api } from "@/lib/api";
import { useLoad } from "@/lib/useLoad";

export interface KelasSaya {
  kelas_id: number;
  nama: string;
  jumlah_siswa: number;
  total_mapel: number;
  mapel_terkirim: number;
  persen_terkirim: number;
  rapor_cetak_terkunci: boolean;
}

export default function WaliKelasLayout({ children }: { children: ReactNode }) {
  const { data } = useLoad<KelasSaya[]>(() => api.get("/wali-kelas/kelas-saya"));

  const menu: MenuItem[] = [
    { label: "Beranda", href: "/wali-kelas", ikon: "beranda" },
    ...((data ?? []).length > 0 ? [{ label: "Kelas Saya", seksi: true }] : []),
    ...(data ?? []).map((k) => ({
      label: k.nama,
      href: `/wali-kelas/kelas/${k.kelas_id}`,
      ikon: "kotak",
    })),
  ];

  return (
    <AuthGate peran="wali_kelas">
      <DashboardShell judul="Panel Wali Kelas" menu={menu} peranAktif="wali_kelas">
        {children}
      </DashboardShell>
    </AuthGate>
  );
}
