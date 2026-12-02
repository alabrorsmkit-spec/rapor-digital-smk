"use client";

import type { ReactNode } from "react";
import AuthGate from "@/components/AuthGate";
import DashboardShell, { type MenuItem } from "@/components/DashboardShell";

const MENU: MenuItem[] = [
  { label: "Beranda", href: "/admin" },
  { label: "Monitoring Nilai", href: "/admin/monitoring" },
  { label: "Tahun Ajaran", href: "/admin/tahun-ajaran" },
  { label: "Jurusan", href: "/admin/jurusan" },
  { label: "Mata Pelajaran", href: "/admin/mapel" },
  { label: "Data Guru", href: "/admin/guru" },
  { label: "Data Siswa", href: "/admin/siswa" },
  { label: "Data Kelas", href: "/admin/kelas" },
  { label: "Pengampu (Guru–Mapel–Kelas)", href: "/admin/pengampu" },
  { label: "Audit Log", href: "/admin/audit-log" },
  { label: "Pengaturan", href: "/admin/pengaturan" },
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
