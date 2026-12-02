"use client";

import type { ReactNode } from "react";
import AuthGate from "@/components/AuthGate";
import DashboardShell, { type MenuItem } from "@/components/DashboardShell";

const MENU: MenuItem[] = [
  { label: "Beranda", href: "/admin", ikon: "beranda" },
  { label: "Monitoring Nilai", href: "/admin/monitoring", ikon: "grafik" },
  { label: "Data Master", seksi: true },
  { label: "Tahun Ajaran", href: "/admin/tahun-ajaran", ikon: "kalender" },
  { label: "Jurusan", href: "/admin/jurusan", ikon: "lapisan" },
  { label: "Mata Pelajaran", href: "/admin/mapel", ikon: "buku" },
  { label: "Data Guru", href: "/admin/guru", ikon: "tas" },
  { label: "Data Siswa", href: "/admin/siswa", ikon: "orang" },
  { label: "Data Kelas", href: "/admin/kelas", ikon: "kotak" },
  { label: "Pengampu (Guru–Mapel–Kelas)", href: "/admin/pengampu", ikon: "tautan" },
  { label: "Sistem", seksi: true },
  { label: "Audit Log", href: "/admin/audit-log", ikon: "berkas" },
  { label: "Pengaturan", href: "/admin/pengaturan", ikon: "gerigi" },
];

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <AuthGate peran="admin">
      <DashboardShell judul="Panel Admin" menu={MENU} peranAktif="admin">
        {children}
      </DashboardShell>
    </AuthGate>
  );
}
