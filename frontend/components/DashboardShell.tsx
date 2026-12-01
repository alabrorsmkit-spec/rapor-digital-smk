"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useState, type ReactNode } from "react";
import { api, clearSession, getSession, hrefPeran, LABEL_PERAN } from "@/lib/api";

export interface MenuItem {
  label: string;
  href?: string;
  children?: { label: string; href: string; badge?: string }[];
}

/**
 * Kerangka dashboard mengikuti mockup: sidebar hijau + topbar.
 * Menu dinamis per peran (admin statis; guru dari kelas-anda —
 * mapel dulu lalu dropdown kelas; wali kelas dari kelas-saya),
 * plus pemilih peran untuk akun multi-peran.
 */
export default function DashboardShell({
  judul,
  menu,
  peranAktif,
  children,
}: {
  judul: string;
  menu: MenuItem[];
  peranAktif: string;
  children: ReactNode;
}) {
  const pathname = usePathname();
  const router = useRouter();
  const [sesi] = useState(() => getSession());
  const [grupBuka, setGrupBuka] = useState<Record<string, boolean>>({});

  const nama = sesi?.user.guru?.nama ?? sesi?.user.name ?? sesi?.user.username ?? "Pengguna";
  const konteksLabel = sesi
    ? `Tahun Ajaran ${sesi.konteks.tahun_ajaran} — ${sesi.konteks.semester === "ganjil" ? "Ganjil" : "Genap"}`
    : "";

  async function keluar() {
    try {
      await api.post("/auth/logout");
    } catch {
      /* token mungkin sudah tidak berlaku — tetap bersihkan sesi lokal */
    }
    clearSession();
    router.replace("/login");
  }

  const aktif = (href?: string) => href !== undefined && pathname === href;

  return (
    <div className="flex min-h-screen bg-slate-100 text-slate-900">
      <aside className="hidden w-72 shrink-0 flex-col bg-emerald-900 text-emerald-50 md:flex">
        <div className="border-b border-emerald-800 px-5 py-4">
          <p className="text-base font-bold leading-tight">Rapor Digital SMK</p>
          <p className="text-xs text-emerald-200">SMK IT AL-ABROR</p>
        </div>
        <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
          {menu.map((item, i) =>
            item.children ? (
              <div key={i}>
                <button
                  onClick={() => setGrupBuka((g) => ({ ...g, [item.label]: !(g[item.label] ?? true) }))}
                  className="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-semibold text-emerald-100 hover:bg-emerald-800"
                >
                  <span className="truncate">{item.label}</span>
                  <span className="text-xs">{(grupBuka[item.label] ?? true) ? "▾" : "▸"}</span>
                </button>
                {(grupBuka[item.label] ?? true) &&
                  item.children.map((c) => (
                    <Link
                      key={c.href + c.label}
                      href={c.href}
                      className={`ml-3 flex items-center justify-between rounded-lg px-3 py-1.5 text-sm hover:bg-emerald-800 ${
                        aktif(c.href) ? "bg-emerald-800 font-semibold" : "text-emerald-100"
                      }`}
                    >
                      <span className="truncate">{c.label}</span>
                      {c.badge && <span className="ml-2 shrink-0 text-xs">{c.badge}</span>}
                    </Link>
                  ))}
              </div>
            ) : (
              <Link
                key={i}
                href={item.href ?? "#"}
                className={`block rounded-lg px-3 py-2 text-sm hover:bg-emerald-800 ${
                  aktif(item.href) ? "bg-emerald-800 font-semibold" : ""
                }`}
              >
                {item.label}
              </Link>
            )
          )}
        </nav>
        <div className="px-5 py-4 text-xs text-emerald-300">{konteksLabel}</div>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex flex-wrap items-center justify-between gap-3 bg-white px-5 py-3 shadow-sm">
          <h1 className="truncate text-lg font-semibold">{judul}</h1>
          <div className="flex items-center gap-3 text-sm">
            <span className="hidden text-slate-600 sm:inline">{nama}</span>
            {sesi && sesi.roles.length > 1 ? (
              <select
                value={peranAktif}
                onChange={(e) => router.push(hrefPeran(e.target.value))}
                className="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 outline-none"
                aria-label="Ganti peran"
              >
                {sesi.roles.map((r) => (
                  <option key={r} value={r}>
                    {LABEL_PERAN[r] ?? r}
                  </option>
                ))}
              </select>
            ) : (
              <span className="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                {LABEL_PERAN[peranAktif] ?? peranAktif}
              </span>
            )}
            <Link href="/profil" className="text-emerald-700 hover:underline">
              Profil
            </Link>
            <button onClick={keluar} className="text-emerald-700 hover:underline">
              Keluar
            </button>
          </div>
        </header>

        {/* Navigasi layar kecil: sidebar disembunyikan di HP, menu yang sama
            ditampilkan sebagai deretan tautan yang dapat digeser. */}
        <nav className="flex gap-1.5 overflow-x-auto bg-emerald-900 px-3 py-2 text-emerald-50 md:hidden">
          {menu.flatMap((item, i) =>
            item.children
              ? [
                  <span key={`g-${i}`} className="shrink-0 px-2 py-1.5 text-xs font-bold uppercase tracking-wide text-emerald-300">
                    {item.label}
                  </span>,
                  ...item.children.map((c) => (
                    <Link
                      key={c.href + c.label}
                      href={c.href}
                      className={`shrink-0 rounded-full px-3 py-1.5 text-sm ${aktif(c.href) ? "bg-emerald-700 font-semibold" : "bg-emerald-800"}`}
                    >
                      {c.label}
                    </Link>
                  )),
                ]
              : [
                  <Link
                    key={i}
                    href={item.href ?? "#"}
                    className={`shrink-0 rounded-full px-3 py-1.5 text-sm ${aktif(item.href) ? "bg-emerald-700 font-semibold" : "bg-emerald-800"}`}
                  >
                    {item.label}
                  </Link>,
                ]
          )}
        </nav>

        <main className="flex-1 p-5">{children}</main>
      </div>
    </div>
  );
}
