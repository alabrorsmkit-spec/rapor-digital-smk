import Link from "next/link";
import type { ReactNode } from "react";

export type Peran = "Admin" | "Guru" | "Wali Kelas";

const MENU: Record<Peran, { label: string; href: string }[]> = {
  Admin: [
    { label: "Beranda", href: "/admin" },
    { label: "Data Guru", href: "/admin" },
    { label: "Data Siswa", href: "/admin" },
    { label: "Data Kelas", href: "/admin" },
    { label: "Pengaturan Wali Kelas", href: "/admin" },
    { label: "Status Pengiriman Nilai", href: "/admin" },
  ],
  Guru: [
    { label: "Beranda", href: "/guru" },
    { label: "Komputer dan Jaringan Dasar — X TKJ 1", href: "/guru" },
    { label: "Administrasi Sistem Jaringan — XI TKJ 1", href: "/guru" },
    { label: "Teknologi Layanan Jaringan — XII TKJ 1", href: "/guru" },
  ],
  "Wali Kelas": [
    { label: "Beranda", href: "/wali-kelas" },
    { label: "Pantau Upload Nilai", href: "/wali-kelas" },
    { label: "Rekap Nilai", href: "/wali-kelas" },
    { label: "Cetak Rapor", href: "/wali-kelas" },
  ],
};

/**
 * Kerangka dashboard mengikuti mockup Rapor Digital SMK:
 * sidebar hijau + topbar berisi nama pengguna dan peran.
 * Menu masih placeholder Fase 0 — fitur dikerjakan per fase berikutnya.
 */
export default function DashboardShell({
  peran,
  judul,
  children,
}: {
  peran: Peran;
  judul: string;
  children: ReactNode;
}) {
  return (
    <div className="flex min-h-screen bg-slate-100 text-slate-900">
      <aside className="hidden w-72 shrink-0 flex-col bg-emerald-900 text-emerald-50 md:flex">
        <div className="border-b border-emerald-800 px-5 py-4">
          <p className="text-base font-bold leading-tight">Rapor Digital SMK</p>
          <p className="text-xs text-emerald-200">SMK IT AL-ABROR</p>
        </div>
        <nav className="flex-1 space-y-1 px-3 py-4">
          {MENU[peran].map((item, i) => (
            <Link
              key={i}
              href={item.href}
              className="block rounded-lg px-3 py-2 text-sm hover:bg-emerald-800"
            >
              {item.label}
            </Link>
          ))}
        </nav>
        <div className="px-5 py-4 text-xs text-emerald-300">
          Tahun Ajaran 2026/2027 — Ganjil
        </div>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center justify-between gap-3 bg-white px-5 py-3 shadow-sm">
          <h1 className="truncate text-lg font-semibold">{judul}</h1>
          <div className="flex items-center gap-3 text-sm">
            <span className="hidden text-slate-500 sm:inline">Pengguna</span>
            <span className="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
              {peran}
            </span>
            <Link href="/login" className="text-emerald-700 hover:underline">
              Keluar
            </Link>
          </div>
        </header>
        <main className="flex-1 p-5">{children}</main>
      </div>
    </div>
  );
}

export function PlaceholderCard({
  judul,
  isi,
}: {
  judul: string;
  isi: string;
}) {
  return (
    <div className="rounded-2xl bg-white p-5 shadow-sm">
      <h2 className="font-semibold">{judul}</h2>
      <p className="mt-1 text-sm text-slate-600">{isi}</p>
      <span className="mt-3 inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">
        Placeholder Fase 0 — fitur dikerjakan di fase berikutnya
      </span>
    </div>
  );
}
