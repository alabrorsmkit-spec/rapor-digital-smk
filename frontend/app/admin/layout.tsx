"use client";

import type { ReactNode } from "react";
import AuthGate from "@/components/AuthGate";
import DashboardShell, { type MenuItem } from "@/components/DashboardShell";

const MENU: MenuItem[] = [
  { label: "Beranda", href: "/admin", ikon: "beranda", warna: "indigo" },
  { label: "Monitoring Nilai", href: "/admin/monitoring", ikon: "grafik", warna: "sky" },
  { label: "Data Master", seksi: true },
  { label: "Tahun Ajaran", href: "/admin/tahun-ajaran", ikon: "kalender", warna: "amber" },
  { label: "Jurusan", href: "/admin/jurusan", ikon: "lapisan", warna: "violet" },
  { label: "Mata Pelajaran", href: "/admin/mapel", ikon: "buku", warna: "emerald" },
  { label: "Data Guru", href: "/admin/guru", ikon: "tas", warna: "blue" },
  { label: "Data Siswa", href: "/admin/siswa", ikon: "orang", warna: "teal" },
  { label: "Data Kelas", href: "/admin/kelas", ikon: "kotak", warna: "orange" },
  { label: "Pengampu (Guru–Mapel–Kelas)", href: "/admin/pengampu", ikon: "tautan", warna: "fuchsia" },
  { label: "Pembina Ekstrakurikuler", href: "/admin/pembina-ekskul", ikon: "buku", warna: "rose" },
  { label: "Sistem", seksi: true },
  { label: "Audit Log", href: "/admin/audit-log", ikon: "berkas", warna: "rose" },
  { label: "Akun Admin", href: "/admin/akun-admin", ikon: "orang", warna: "cyan" },
  { label: "Pengaturan", href: "/admin/pengaturan", ikon: "gerigi", warna: "slate" },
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
